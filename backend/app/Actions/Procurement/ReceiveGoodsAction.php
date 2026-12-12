<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\GoodsReceiptStatus;
use App\Enums\PurchaseOrderStatus;
use App\Exceptions\Inventory\LotExpiryRequiredException;
use App\Exceptions\Inventory\OverReceiptException;
use App\Exceptions\Inventory\SerialNumberRequiredException;
use App\Exceptions\Procurement\InvalidPurchaseOrderTransitionException;
use App\Models\Branch;
use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Audit\AuditService;
use App\Services\DocumentNumberService;
use App\Support\MoneyMath;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReceiveGoodsAction
{
    public function __construct(
        private readonly DocumentNumberService $numbers,
        private readonly AuditService $audit,
    ) {}

    /**
     * Create a draft goods receipt against an acknowledged purchase order.
     *
     * @param  array{
     *     supplier_delivery_note?: string|null,
     *     received_at?: string|null,
     *     notes?: string|null,
     *     lines: array<int, array{
     *         purchase_order_line_id: int,
     *         received_quantity: string|float,
     *         unit?: string|null,
     *         warehouse_location_id?: int|null,
     *         lot_number?: string|null,
     *         batch_number?: string|null,
     *         manufactured_at?: string|null,
     *         expires_at?: string|null,
     *         serial_number?: string|null,
     *         unit_cost?: string|float|null,
     *     }>,
     * }  $data
     */
    public function execute(PurchaseOrder $order, Warehouse $warehouse, Branch $branch, array $data, User $user): GoodsReceipt
    {
        if (! in_array($order->status, [
            PurchaseOrderStatus::Approved,
            PurchaseOrderStatus::Sent,
            PurchaseOrderStatus::Acknowledged,
            PurchaseOrderStatus::PartiallyReceived,
        ], true)) {
            throw new InvalidPurchaseOrderTransitionException('Goods can only be received against sent or acknowledged purchase orders.');
        }

        $orderLines = $order->lines()->with('inventoryItem')->get()->keyBy('id');

        foreach ($data['lines'] as $line) {
            $orderLine = $orderLines->get((int) $line['purchase_order_line_id']);

            if ($orderLine === null) {
                throw new InvalidPurchaseOrderTransitionException('Unknown purchase order line.');
            }

            $remaining = MoneyMath::sub($orderLine->ordered_quantity, $orderLine->received_quantity, 3);

            if (MoneyMath::compare((string) $line['received_quantity'], $remaining) > 0) {
                throw new OverReceiptException(
                    "Received quantity for line {$orderLine->id} exceeds the remaining ordered quantity ({$remaining}).",
                );
            }

            $item = $orderLine->inventoryItem;

            if ($item->track_lots || $item->track_expiry) {
                if (empty($line['lot_number']) || empty($line['expires_at'])) {
                    throw new LotExpiryRequiredException("Lot and expiry are required for item {$item->sku}.");
                }
            }

            if ($item->track_serials && empty($line['serial_number'])) {
                throw new SerialNumberRequiredException("A serial number is required for item {$item->sku}.");
            }
        }

        return DB::transaction(function () use ($order, $warehouse, $branch, $data, $user): GoodsReceipt {
            $receipt = GoodsReceipt::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $order->company_id,
                'branch_id' => $branch->id,
                'warehouse_id' => $warehouse->id,
                'supplier_id' => $order->supplier_id,
                'purchase_order_id' => $order->id,
                'receipt_number' => $this->numbers->generate('GR', 'goods_receipts'),
                'supplier_delivery_note' => $data['supplier_delivery_note'] ?? null,
                'received_at' => $data['received_at'] ?? now()->toDateString(),
                'received_by' => $user->id,
                'status' => GoodsReceiptStatus::Draft->value,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['lines'] as $line) {
                $orderLine = $order->lines()->with('inventoryItem')->findOrFail((int) $line['purchase_order_line_id']);

                $receipt->lines()->create([
                    'purchase_order_line_id' => $orderLine->id,
                    'inventory_item_id' => $orderLine->inventory_item_id,
                    'warehouse_location_id' => $line['warehouse_location_id'] ?? null,
                    'received_quantity' => (string) $line['received_quantity'],
                    'accepted_quantity' => '0',
                    'rejected_quantity' => '0',
                    'unit' => $line['unit'] ?? $orderLine->unit,
                    'lot_number' => $line['lot_number'] ?? null,
                    'batch_number' => $line['batch_number'] ?? null,
                    'manufactured_at' => $line['manufactured_at'] ?? null,
                    'expires_at' => $line['expires_at'] ?? null,
                    'serial_number' => $line['serial_number'] ?? null,
                    'unit_cost' => (string) ($line['unit_cost'] ?? $orderLine->unit_price),
                    'rejection_reason' => null,
                ]);
            }

            $this->audit->record($user, 'goods_receipt.created', 'goods_receipt', $receipt->id, $receipt->uuid, [
                'number' => $receipt->receipt_number,
                'purchase_order_number' => $order->purchase_order_number,
            ]);

            return $receipt->load('lines');
        });
    }
}
