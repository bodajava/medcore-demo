<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Models\Company;
use App\Models\InventoryBalance;
use App\Models\ReorderRule;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Support\MoneyMath;

/**
 * Generate reorder suggestions from enabled reorder rules.
 *
 * A suggestion is raised when the available quantity drops below the
 * reorder point. Suggestions never create purchase orders automatically;
 * converting them into documents remains a human decision.
 */
class GenerateReorderSuggestionsAction
{
    public function __construct(private readonly AuditService $audit) {}

    /**
     * @return array<int, array{
     *     rule_id: int,
     *     inventory_item_id: int,
     *     sku: string,
     *     name: string,
     *     warehouse_id: int,
     *     warehouse_code: string,
     *     supplier_id: int|null,
     *     supplier_name: string|null,
     *     available: string,
     *     reorder_point: string,
     *     suggested_quantity: string,
     *     lead_time_days: int,
     * }>
     */
    public function execute(Company $company, ?int $warehouseId = null, ?User $user = null): array
    {
        $rules = ReorderRule::query()
            ->where('company_id', $company->id)
            ->where('enabled', true)
            ->when($warehouseId !== null, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->with(['warehouse', 'inventoryItem', 'preferredSupplier'])
            ->get();

        $suggestions = [];

        foreach ($rules as $rule) {
            $balance = InventoryBalance::query()
                ->where('company_id', $company->id)
                ->where('warehouse_id', $rule->warehouse_id)
                ->where('inventory_item_id', $rule->inventory_item_id)
                ->whereNull('warehouse_location_id')
                ->first();

            $available = $balance?->available ?? '0';

            if (MoneyMath::compare($available, (string) $rule->reorder_point) >= 0) {
                continue;
            }

            $suggested = $rule->maximum_quantity !== null
                ? MoneyMath::max(
                    MoneyMath::sub((string) $rule->maximum_quantity, $available, 3),
                    (string) $rule->reorder_quantity,
                )
                : (string) $rule->reorder_quantity;

            $suggestions[] = [
                'rule_id' => $rule->id,
                'inventory_item_id' => $rule->inventory_item_id,
                'sku' => $rule->inventoryItem->sku,
                'name' => $rule->inventoryItem->name,
                'warehouse_id' => $rule->warehouse_id,
                'warehouse_code' => $rule->warehouse->code,
                'supplier_id' => $rule->preferred_supplier_id,
                'supplier_name' => $rule->preferredSupplier?->name,
                'available' => $available,
                'reorder_point' => (string) $rule->reorder_point,
                'suggested_quantity' => $suggested,
                'lead_time_days' => $rule->lead_time_days,
            ];
        }

        if ($user !== null && $suggestions !== []) {
            $this->audit->record($user, 'reorder.suggestions_generated', 'reorder_rule', null, null, [
                'count' => count($suggestions),
            ]);
        }

        return $suggestions;
    }
}
