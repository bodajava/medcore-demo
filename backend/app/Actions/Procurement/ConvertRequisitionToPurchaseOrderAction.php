<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\PurchaseOrderStatus;
use App\Enums\RequisitionLineStatus;
use App\Enums\RequisitionStatus;
use App\Exceptions\Procurement\InvalidRequisitionTransitionException;
use App\Models\Branch;
use App\Models\Company;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Audit\AuditService;
use App\Services\DocumentNumberService;
use App\Support\MoneyMath;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ConvertRequisitionToPurchaseOrderAction
{
    public function __construct(
        private readonly DocumentNumberService $numbers,
        private readonly AuditService $audit,
    ) {}

    /**
     * Convert an approved requisition into a draft purchase order. Unit
     * prices are resolved server-side from the supplier catalog or the
     * requisition estimate; client prices are never trusted.
     *
     * @param  array{
     *     supplier_id: int,
     *     warehouse_id?: int|null,
     *     expected_delivery_at?: string|null,
     *     currency?: string|null,
     *     notes?: string|null,
     *     line_ids?: array<int>|null,
     * }  $data
     */
    public function execute(
        PurchaseRequisition $requisition,
        Supplier $supplier,
        Branch $branch,
        array $data,
        Company $company,
        User $user,
    ): PurchaseOrder {
        if (! in_array($requisition->status, [RequisitionStatus::Approved, RequisitionStatus::PartiallyApproved], true)) {
            throw new InvalidRequisitionTransitionException('Only approved requisitions can be converted to purchase orders.');
        }

        if ($requisition->company_id !== $supplier->company_id) {
            throw new InvalidRequisitionTransitionException('The supplier does not belong to this company.');
        }

        $warehouse = null;
        if (! empty($data['warehouse_id'])) {
            $warehouse = Warehouse::query()
                ->where('company_id', $company->id)
                ->where('id', $data['warehouse_id'])
                ->first();
        }

        return DB::transaction(function () use ($requisition, $supplier, $branch, $data, $company, $user, $warehouse): PurchaseOrder {
            $lines = $requisition->lines()
                ->whereIn('status', [RequisitionLineStatus::Approved->value, RequisitionLineStatus::PartiallyApproved->value])
                ->when(isset($data['line_ids']), fn ($q) => $q->whereIn('id', $data['line_ids']))
                ->get();

            if ($lines->isEmpty()) {
                throw new InvalidRequisitionTransitionException('No approved lines are available for conversion.');
            }

            $supplierPrices = $supplier->supplierItems()
                ->with('inventoryItem')
                ->get()
                ->keyBy('inventory_item_id');

            $subtotal = '0';
            $taxAmount = '0';
            $total = '0';

            $order = PurchaseOrder::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $company->id,
                'branch_id' => $branch->id,
                'supplier_id' => $supplier->id,
                'warehouse_id' => $warehouse?->id,
                'requisition_id' => $requisition->id,
                'purchase_order_number' => $this->numbers->generate('PO', 'purchase_orders'),
                'currency' => $data['currency'] ?? $supplier->currency,
                'exchange_rate' => '1',
                'subtotal' => '0',
                'discount_amount' => '0',
                'tax_amount' => '0',
                'shipping_amount' => '0',
                'total_amount' => '0',
                'status' => PurchaseOrderStatus::Draft->value,
                'expected_delivery_at' => $data['expected_delivery_at'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $user->id,
            ]);

            foreach ($lines as $line) {
                $price = $supplierPrices->has($line->inventory_item_id)
                    ? (string) $supplierPrices->get($line->inventory_item_id)->unit_price
                    : (string) ($line->estimated_unit_price ?? '0');

                $qty = (string) ($line->approved_quantity ?? $line->requested_quantity);
                $lineTotal = MoneyMath::mul($qty, $price, 2);

                $order->lines()->create([
                    'inventory_item_id' => $line->inventory_item_id,
                    'ordered_quantity' => $qty,
                    'received_quantity' => '0',
                    'invoiced_quantity' => '0',
                    'unit' => $line->unit,
                    'unit_price' => $price,
                    'discount_amount' => '0',
                    'tax_rate' => '0',
                    'tax_amount' => '0',
                    'line_total' => $lineTotal,
                    'expected_delivery_at' => $data['expected_delivery_at'] ?? null,
                ]);

                $subtotal = MoneyMath::add($subtotal, $lineTotal, 2);
            }

            $total = MoneyMath::add($subtotal, $taxAmount, 2);

            $order->update([
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $total,
            ]);

            $requisition->update(['status' => RequisitionStatus::Converted->value]);

            $this->audit->record($user, 'purchase_order.created_from_requisition', 'purchase_order', $order->id, $order->uuid, [
                'number' => $order->purchase_order_number,
                'requisition_number' => $requisition->requisition_number,
            ]);

            return $order->load('lines.inventoryItem');
        });
    }
}
