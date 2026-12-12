<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\GoodsReceiptStatus;
use App\Enums\InventoryMovementType;
use App\Enums\PurchaseOrderStatus;
use App\Enums\StockMovementType;
use App\Exceptions\Inventory\OverReceiptException;
use App\Exceptions\Procurement\InvalidGoodsReceiptTransitionException;
use App\Models\GoodsReceipt;
use App\Models\InventoryLot;
use App\Models\MedicationBatch;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Inventory\InventoryAvailabilityService;
use App\Services\Inventory\InventoryUnitConverter;
use App\Services\Procurement\ProcurementAccountingService;
use App\Support\MoneyMath;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PostGoodsReceiptAction
{
    public function __construct(
        private readonly InventoryAvailabilityService $availability,
        private readonly ProcurementAccountingService $accounting,
        private readonly AuditService $audit,
    ) {}

    /**
     * Post an inspected goods receipt into stock and accounting.
     *
     * Runs inside a single transaction: purchase order lines are locked so
     * concurrent receipts can never over-receive. Every accepted quantity
     * creates an immutable inventory movement, updates the lot ledger and
     * balance projection, and is mirrored into the legacy pharmacy
     * MedicationBatch when the item is a medication.
     */
    public function execute(GoodsReceipt $receipt, User $user): GoodsReceipt
    {
        if (! in_array($receipt->status, [GoodsReceiptStatus::Accepted, GoodsReceiptStatus::PartiallyAccepted], true)) {
            throw new InvalidGoodsReceiptTransitionException('Only accepted goods receipts can be posted.');
        }

        return DB::transaction(function () use ($receipt, $user): GoodsReceipt {
            $receipt = $receipt->fresh();
            $order = $receipt->purchaseOrder()->lockForUpdate()->firstOrFail();
            $warehouse = $receipt->warehouse;

            $orderLines = $order->lines()->with('inventoryItem')->lockForUpdate()->get()->keyBy('id');

            $receiptLines = $receipt->lines()->with('inventoryItem')->lockForUpdate()->get();

            foreach ($receiptLines as $line) {
                if (MoneyMath::compare($line->accepted_quantity, '0', 3) <= 0) {
                    continue;
                }

                $orderLine = $orderLines->get($line->purchase_order_line_id);

                if ($orderLine === null) {
                    throw new InvalidGoodsReceiptTransitionException("Purchase order line missing for receipt line {$line->id}.");
                }

                // Concurrency-safe over-receipt guard (re-validated under lock).
                $remaining = MoneyMath::sub($orderLine->ordered_quantity, $orderLine->received_quantity, 3);

                if (MoneyMath::compare($line->accepted_quantity, $remaining) > 0) {
                    throw new OverReceiptException(
                        "Accepted quantity for line {$orderLine->id} exceeds the remaining ordered quantity ({$remaining}).",
                    );
                }

                $item = $orderLine->inventoryItem;
                $baseQty = InventoryUnitConverter::toBase($line->accepted_quantity, $item->conversion_factor);

                $location = $line->warehouseLocation;

                // Update the lot ledger and balance projection.
                $lot = $this->availability->receive(
                    $item,
                    $warehouse,
                    $location,
                    $baseQty,
                    $line->unit_cost,
                    $user,
                    [
                        'lot_number' => $line->lot_number ?? 'LOT-'.Str::upper(Str::random(8)),
                        'batch_number' => $line->batch_number,
                        'manufactured_at' => $line->manufactured_at?->toDateString(),
                        'expires_at' => $line->expires_at?->toDateString(),
                    ],
                    InventoryMovementType::Receive->value,
                    'goods_receipt',
                    $receipt->id,
                    $line->id,
                    'Goods receipt '.$receipt->receipt_number,
                );

                $line->update(['accepted_quantity' => $line->accepted_quantity]);

                // Mirror into the legacy pharmacy stock so dispensing
                // workflows see the new stock (see documentation).
                if ($item->medication_id !== null) {
                    $this->syncLegacyMedicationBatch($receipt, $item->medication_id, $line, $baseQty, $lot);
                }

                $orderLine->update([
                    'received_quantity' => MoneyMath::add($orderLine->received_quantity, $line->accepted_quantity, 3),
                ]);
            }

            $fullyReceived = $orderLines->every(fn ($line) => MoneyMath::compare($line->fresh()->received_quantity, $line->ordered_quantity) >= 0);

            $order->update([
                'status' => $fullyReceived
                    ? PurchaseOrderStatus::Received->value
                    : PurchaseOrderStatus::PartiallyReceived->value,
            ]);

            $receipt->update(['status' => GoodsReceiptStatus::Posted->value]);

            // Strict accounting: missing configuration raises
            // ACCOUNTING_CONFIGURATION_REQUIRED and rolls back the whole
            // posting; auto-post skipping is never treated as success.
            $this->accounting->postGoodsReceipt($receipt->fresh(), $user);

            $this->audit->record($user, 'goods_receipt.posted', 'goods_receipt', $receipt->id, $receipt->uuid, [
                'number' => $receipt->receipt_number,
                'value' => $this->accounting->receiptValue($receipt->fresh()),
            ]);

            return $receipt->fresh(['lines', 'purchaseOrder']);
        });
    }

    private function syncLegacyMedicationBatch(GoodsReceipt $receipt, int $medicationId, $line, string $baseQty, InventoryLot $lot): void
    {
        $batch = MedicationBatch::query()
            ->where('company_id', $receipt->company_id)
            ->where('branch_id', $receipt->warehouse->branch_id)
            ->where('medication_id', $medicationId)
            ->where('batch_number', $line->batch_number ?? $line->lot_number)
            ->lockForUpdate()
            ->first();

        if ($batch === null) {
            $batch = MedicationBatch::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $receipt->company_id,
                'branch_id' => $receipt->warehouse->branch_id,
                'medication_id' => $medicationId,
                'batch_number' => $line->batch_number ?? $line->lot_number,
                'expiry_date' => $line->expires_at?->toDateString(),
                'quantity_received' => $baseQty,
                'quantity_available' => $baseQty,
                'unit_cost' => $line->unit_cost,
                'supplier' => $receipt->supplier->name,
                'received_at' => $receipt->received_at,
            ]);
        } else {
            $batch->update([
                'quantity_received' => MoneyMath::add($batch->quantity_received, $baseQty, 3),
                'quantity_available' => MoneyMath::add($batch->quantity_available, $baseQty, 3),
                'unit_cost' => $line->unit_cost,
            ]);
        }

        $lot->update(['medication_batch_id' => $batch->id]);

        StockMovement::query()->create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $receipt->company_id,
            'branch_id' => $receipt->warehouse->branch_id,
            'medication_id' => $medicationId,
            'medication_batch_id' => $batch->id,
            'type' => StockMovementType::Receive,
            'quantity' => $baseQty,
            'reference_type' => 'goods_receipt',
            'reference_id' => $receipt->id,
            'performed_by' => $receipt->received_by,
            'occurred_at' => now(),
            'reason' => 'Goods receipt '.$receipt->receipt_number,
        ]);
    }
}
