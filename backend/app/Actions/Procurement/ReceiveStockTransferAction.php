<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\InventoryMovementType;
use App\Enums\StockTransferStatus;
use App\Exceptions\Inventory\NonPositiveQuantityException;
use App\Exceptions\Procurement\InvalidStockTransferTransitionException;
use App\Models\InventoryBalance;
use App\Models\InventoryLot;
use App\Models\StockTransfer;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Inventory\InventoryAvailabilityService;
use App\Services\Inventory\InventoryUnitConverter;
use App\Support\MoneyMath;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReceiveStockTransferAction
{
    public function __construct(
        private readonly InventoryAvailabilityService $availability,
        private readonly AuditService $audit,
    ) {}

    /**
     * Receive an in-transit transfer at the destination warehouse. Received
     * quantities create destination lots mirroring the source lot metadata
     * and reduce the destination in-transit balance.
     *
     * @param  array<int, array{line_id: int, received_quantity: string|float}>  $receipts
     */
    public function execute(StockTransfer $transfer, array $receipts, User $user): StockTransfer
    {
        if ($transfer->status !== StockTransferStatus::InTransit) {
            throw new InvalidStockTransferTransitionException('Only in-transit stock transfers can be received.');
        }

        return DB::transaction(function () use ($transfer, $receipts, $user): StockTransfer {
            $transfer = $transfer->fresh();
            $destination = $transfer->destinationWarehouse;
            $receivedCount = 0;
            $lineCount = $transfer->lines()->count();

            foreach ($transfer->lines()->with('inventoryItem', 'inventoryLot')->lockForUpdate()->get() as $line) {
                $decision = null;

                foreach ($receipts as $item) {
                    if ((int) $item['line_id'] === $line->id) {
                        $decision = $item;

                        break;
                    }
                }

                if ($decision === null) {
                    throw new InvalidStockTransferTransitionException("No receipt decision provided for line {$line->id}.");
                }

                if (MoneyMath::compare((string) $decision['received_quantity'], $line->shipped_quantity) > 0) {
                    throw new NonPositiveQuantityException('Received quantity cannot exceed the shipped quantity.');
                }

                $item = $line->inventoryItem;
                $received = (string) $decision['received_quantity'];

                if (MoneyMath::compare($received, '0', 3) <= 0) {
                    $line->update(['received_quantity' => '0']);

                    continue;
                }

                $baseQty = InventoryUnitConverter::toBase($received, $item->conversion_factor);

                $sourceLot = $line->inventoryLot;

                $lot = InventoryLot::query()->create([
                    'uuid' => (string) Str::uuid(),
                    'company_id' => $transfer->company_id,
                    'inventory_item_id' => $item->id,
                    'warehouse_id' => $destination->id,
                    'warehouse_location_id' => null,
                    'goods_receipt_line_id' => null,
                    'medication_batch_id' => null,
                    'lot_number' => $sourceLot?->lot_number ?? 'LOT-'.Str::upper(Str::random(8)),
                    'batch_number' => $sourceLot?->batch_number,
                    'manufactured_at' => $sourceLot?->manufactured_at?->toDateString(),
                    'expires_at' => $sourceLot?->expires_at?->toDateString(),
                    'received_quantity' => $baseQty,
                    'available_quantity' => $baseQty,
                    'reserved_quantity' => '0',
                    'quarantined_quantity' => '0',
                    'unit_cost' => $sourceLot?->unit_cost ?? '0',
                    'status' => 'available',
                ]);

                $this->availability->recordMovement(
                    $item,
                    $destination,
                    null,
                    $lot,
                    $baseQty,
                    $sourceLot?->unit_cost ?? '0',
                    $user,
                    InventoryMovementType::TransferIn->value,
                    'stock_transfer',
                    $transfer->id,
                    'Stock transfer '.$transfer->transfer_number,
                );

                $balance = InventoryBalance::query()->firstOrCreate(
                    [
                        'company_id' => $transfer->company_id,
                        'warehouse_id' => $destination->id,
                        'inventory_item_id' => $item->id,
                        'warehouse_location_id' => null,
                    ],
                    [
                        'branch_id' => $destination->branch_id,
                        'on_hand' => '0',
                        'reserved' => '0',
                        'available' => '0',
                        'quarantined' => '0',
                        'in_transit' => '0',
                        'average_cost' => '0',
                    ],
                );

                $balance->update([
                    'in_transit' => MoneyMath::sub($balance->in_transit, $baseQty, 3),
                    'last_movement_at' => now(),
                ]);

                $this->availability->recomputeBalance($item, $destination, null);

                $line->update(['received_quantity' => $received]);

                if (MoneyMath::compare($received, '0', 3) > 0) {
                    $receivedCount++;
                }
            }

            $allReceived = $transfer->lines()->whereRaw('CAST(received_quantity AS DECIMAL(14,3)) >= CAST(shipped_quantity AS DECIMAL(14,3))')->count() === $lineCount;

            $transfer->update([
                'status' => $allReceived ? StockTransferStatus::Received->value : StockTransferStatus::PartiallyReceived->value,
                'received_at' => now(),
                'received_by' => $user->id,
            ]);

            $this->audit->record($user, 'stock_transfer.received', 'stock_transfer', $transfer->id, $transfer->uuid, [
                'number' => $transfer->transfer_number,
                'lines_received' => $receivedCount,
            ]);

            return $transfer->fresh(['lines.inventoryItem']);
        });
    }
}
