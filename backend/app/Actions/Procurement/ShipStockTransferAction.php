<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\InventoryMovementType;
use App\Enums\StockTransferStatus;
use App\Exceptions\Procurement\InvalidStockTransferTransitionException;
use App\Models\InventoryBalance;
use App\Models\StockTransfer;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Inventory\InventoryAvailabilityService;
use App\Services\Inventory\InventoryUnitConverter;
use App\Support\MoneyMath;
use Illuminate\Support\Facades\DB;

class ShipStockTransferAction
{
    public function __construct(
        private readonly InventoryAvailabilityService $availability,
        private readonly AuditService $audit,
    ) {}

    /**
     * Ship an approved transfer: source stock is consumed (FEFO/FIFO) and
     * recorded as in transit at the destination. The destination balance is
     * only increased when the transfer is received.
     */
    public function execute(StockTransfer $transfer, User $user): StockTransfer
    {
        if ($transfer->status !== StockTransferStatus::Approved) {
            throw new InvalidStockTransferTransitionException('Only approved stock transfers can be shipped.');
        }

        return DB::transaction(function () use ($transfer, $user): StockTransfer {
            $transfer = $transfer->fresh();
            $source = $transfer->sourceWarehouse;

            foreach ($transfer->lines()->with('inventoryItem')->lockForUpdate()->get() as $line) {
                $item = $line->inventoryItem;
                $baseQty = InventoryUnitConverter::toBase($line->requested_quantity, $item->conversion_factor);

                $allocations = $this->availability->consume(
                    $item,
                    $source,
                    $baseQty,
                    $user,
                    InventoryMovementType::TransferOut->value,
                    'stock_transfer',
                    $transfer->id,
                    'Stock transfer '.$transfer->transfer_number,
                );

                $line->update([
                    'shipped_quantity' => $line->requested_quantity,
                    'inventory_lot_id' => $allocations[0]['lot']->id ?? null,
                ]);
            }

            // Track in-transit quantity at the destination balance.
            foreach ($transfer->lines()->with('inventoryItem')->get() as $line) {
                $baseQty = InventoryUnitConverter::toBase($line->shipped_quantity, $line->inventoryItem->conversion_factor);

                $balance = InventoryBalance::query()->firstOrCreate(
                    [
                        'company_id' => $transfer->company_id,
                        'warehouse_id' => $transfer->destination_warehouse_id,
                        'inventory_item_id' => $line->inventory_item_id,
                        'warehouse_location_id' => null,
                    ],
                    [
                        'branch_id' => $transfer->destinationWarehouse->branch_id,
                        'on_hand' => '0',
                        'reserved' => '0',
                        'available' => '0',
                        'quarantined' => '0',
                        'in_transit' => '0',
                        'average_cost' => '0',
                    ],
                );

                $balance->update([
                    'in_transit' => MoneyMath::add($balance->in_transit, $baseQty, 3),
                    'last_movement_at' => now(),
                ]);
            }

            $transfer->update([
                'status' => StockTransferStatus::InTransit->value,
                'shipped_at' => now(),
                'shipped_by' => $user->id,
            ]);

            $this->audit->record($user, 'stock_transfer.shipped', 'stock_transfer', $transfer->id, $transfer->uuid, [
                'number' => $transfer->transfer_number,
            ]);

            return $transfer->fresh(['lines.inventoryItem']);
        });
    }
}
