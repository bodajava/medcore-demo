<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\SupplierReturnStatus;
use App\Models\Branch;
use App\Models\Company;
use App\Models\GoodsReceipt;
use App\Models\InventoryItem;
use App\Models\Supplier;
use App\Models\SupplierReturn;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Audit\AuditService;
use App\Services\DocumentNumberService;
use App\Services\Inventory\InventoryAvailabilityService;
use App\Services\Inventory\InventoryUnitConverter;
use App\Support\MoneyMath;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateSupplierReturnAction
{
    public function __construct(
        private readonly DocumentNumberService $numbers,
        private readonly InventoryAvailabilityService $availability,
        private readonly AuditService $audit,
    ) {}

    /**
     * Create a supplier return request. Unit costs are resolved server-side
     * from the lot ledger (FEFO/FIFO cost of the available stock), never
     * from client input.
     *
     * @param  array{
     *     goods_receipt_id?: int|null,
     *     reason: string,
     *     lines: array<int, array{inventory_item_id: int, inventory_lot_id?: int|null, quantity: string|float}>,
     * }  $data
     */
    public function execute(
        Supplier $supplier,
        Warehouse $warehouse,
        Branch $branch,
        Company $company,
        array $data,
        User $user,
    ): SupplierReturn {
        $goodsReceipt = null;
        if (! empty($data['goods_receipt_id'])) {
            $goodsReceipt = GoodsReceipt::query()
                ->where('company_id', $company->id)
                ->where('id', $data['goods_receipt_id'])
                ->first();
        }

        return DB::transaction(function () use ($supplier, $warehouse, $branch, $company, $data, $user, $goodsReceipt): SupplierReturn {
            $return = SupplierReturn::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $company->id,
                'branch_id' => $branch->id,
                'supplier_id' => $supplier->id,
                'warehouse_id' => $warehouse->id,
                'goods_receipt_id' => $goodsReceipt?->id,
                'return_number' => $this->numbers->generate('SR', 'supplier_returns'),
                'status' => SupplierReturnStatus::Draft->value,
                'reason' => $data['reason'],
                'total_amount' => '0',
                'created_by' => $user->id,
            ]);

            $total = '0';

            foreach ($data['lines'] as $lineData) {
                $item = InventoryItem::query()
                    ->where('company_id', $company->id)
                    ->where('id', $lineData['inventory_item_id'])
                    ->firstOrFail();

                $baseQty = InventoryUnitConverter::toBase((string) $lineData['quantity'], $item->conversion_factor);

                $this->availability->assertAvailable($item, $warehouse, $baseQty);

                // Resolve unit cost from the lot ledger (FIFO-first lot cost).
                $lot = null;
                if (! empty($lineData['inventory_lot_id'])) {
                    $lot = $item->lots()
                        ->where('warehouse_id', $warehouse->id)
                        ->where('id', $lineData['inventory_lot_id'])
                        ->first();
                }

                $unitCost = $lot !== null ? (string) $lot->unit_cost : $this->resolveAverageCost($item, $warehouse);
                $lineTotal = MoneyMath::mul($lineData['quantity'], $unitCost, 2);

                $return->lines()->create([
                    'inventory_item_id' => $item->id,
                    'inventory_lot_id' => $lot?->id,
                    'quantity' => (string) $lineData['quantity'],
                    'unit_cost' => $unitCost,
                    'reason' => $data['reason'],
                    'line_total' => $lineTotal,
                ]);

                $total = MoneyMath::add($total, $lineTotal, 2);
            }

            $return->update(['total_amount' => $total]);

            $this->audit->record($user, 'supplier_return.created', 'supplier_return', $return->id, $return->uuid, [
                'number' => $return->return_number,
            ]);

            return $return->load('lines.inventoryItem');
        });
    }

    private function resolveAverageCost(InventoryItem $item, Warehouse $warehouse): string
    {
        $balance = $item->balances()
            ->where('warehouse_id', $warehouse->id)
            ->first();

        return $balance !== null && ! MoneyMath::isZero($balance->average_cost, 2)
            ? (string) $balance->average_cost
            : '0';
    }
}
