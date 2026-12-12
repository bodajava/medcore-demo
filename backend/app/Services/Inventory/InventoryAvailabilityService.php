<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Enums\InventoryLotStatus;
use App\Enums\InventoryMovementType;
use App\Exceptions\Inventory\InventoryInsufficientStockException;
use App\Exceptions\Inventory\NegativeStockException;
use App\Exceptions\Inventory\NonPositiveQuantityException;
use App\Models\InventoryBalance;
use App\Models\InventoryItem;
use App\Models\InventoryLot;
use App\Models\InventoryMovement;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use App\Support\MoneyMath;
use Illuminate\Support\Str;

/**
 * Inventory ledger engine.
 *
 * inventory_balances and inventory_lots are projections derived from the
 * immutable inventory_movements ledger. Every posting action must record its
 * movements through this service inside its own transaction so balances and
 * lots always agree with the ledger.
 *
 * FEFO (first-expiry-first-out) is applied to items that track expiry;
 * FIFO is applied to everything else.
 */
final class InventoryAvailabilityService
{
    /**
     * Sum of available (non-reserved, non-quarantined) quantity for an item
     * in a warehouse, across all usable lots.
     */
    public function availableQuantity(InventoryItem $item, Warehouse $warehouse): string
    {
        return (string) InventoryLot::query()
            ->where('company_id', $item->company_id)
            ->where('inventory_item_id', $item->id)
            ->where('warehouse_id', $warehouse->id)
            ->where('status', InventoryLotStatus::Available)
            ->sum('available_quantity');
    }

    public function assertAvailable(InventoryItem $item, Warehouse $warehouse, string|int|float $quantity): void
    {
        if (MoneyMath::compare($quantity, '0') <= 0) {
            throw new NonPositiveQuantityException;
        }

        if (MoneyMath::compare($this->availableQuantity($item, $warehouse), $quantity) < 0) {
            throw new InventoryInsufficientStockException;
        }
    }

    /**
     * Record a positive inbound movement and update the lot + balance.
     *
     * @param  array{
     *     lot_number: string,
     *     batch_number?: string|null,
     *     manufactured_at?: string|null,
     *     expires_at?: string|null,
     *     serial_number?: string|null,
     * }  $lotData
     */
    public function receive(
        InventoryItem $item,
        Warehouse $warehouse,
        ?WarehouseLocation $location,
        string|int|float $quantity,
        string|int|float $unitCost,
        User $user,
        array $lotData,
        string $movementType,
        ?string $referenceType,
        ?int $referenceId,
        ?int $goodsReceiptLineId = null,
        ?string $reason = null,
    ): InventoryLot {
        if (MoneyMath::compare($quantity, '0') <= 0) {
            throw new NonPositiveQuantityException;
        }

        $lot = InventoryLot::query()
            ->where('company_id', $item->company_id)
            ->where('inventory_item_id', $item->id)
            ->where('warehouse_id', $warehouse->id)
            ->where('lot_number', $lotData['lot_number'])
            ->where('status', InventoryLotStatus::Available)
            ->lockForUpdate()
            ->first();

        if ($lot === null) {
            $lot = InventoryLot::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $item->company_id,
                'inventory_item_id' => $item->id,
                'warehouse_id' => $warehouse->id,
                'warehouse_location_id' => $location?->id,
                'goods_receipt_line_id' => $goodsReceiptLineId,
                'lot_number' => $lotData['lot_number'],
                'batch_number' => $lotData['batch_number'] ?? null,
                'manufactured_at' => $lotData['manufactured_at'] ?? null,
                'expires_at' => $lotData['expires_at'] ?? null,
                'received_quantity' => (string) $quantity,
                'available_quantity' => (string) $quantity,
                'reserved_quantity' => '0',
                'quarantined_quantity' => '0',
                'unit_cost' => (string) $unitCost,
                'status' => InventoryLotStatus::Available,
            ]);
        } else {
            $lot->update([
                'received_quantity' => MoneyMath::add($lot->received_quantity, $quantity, 3),
                'available_quantity' => MoneyMath::add($lot->available_quantity, $quantity, 3),
                'unit_cost' => (string) $unitCost,
                'warehouse_location_id' => $location?->id ?? $lot->warehouse_location_id,
            ]);
        }

        $this->recordMovement(
            $item,
            $warehouse,
            $location,
            $lot,
            $quantity,
            $unitCost,
            $user,
            $movementType,
            $referenceType,
            $referenceId,
            $reason ?? 'Stock received',
        );

        $this->recomputeBalance($item, $warehouse, $location);

        return $lot->fresh();
    }

    /**
     * Consume quantity from available lots using FEFO (expiry-tracked items)
     * or FIFO. Allocations are returned for accounting purposes.
     *
     * @return array<int, array{lot: InventoryLot, quantity: string, unit_cost: string}>
     */
    public function consume(
        InventoryItem $item,
        Warehouse $warehouse,
        string|int|float $quantity,
        User $user,
        string $movementType,
        ?string $referenceType,
        ?int $referenceId,
        ?string $reason = null,
        bool $allowNegative = false,
    ): array {
        if (MoneyMath::compare($quantity, '0') <= 0) {
            throw new NonPositiveQuantityException;
        }

        $this->assertAvailable($item, $warehouse, $quantity);

        $lots = InventoryLot::query()
            ->where('company_id', $item->company_id)
            ->where('inventory_item_id', $item->id)
            ->where('warehouse_id', $warehouse->id)
            ->where('status', InventoryLotStatus::Available)
            ->whereRaw('CAST(available_quantity AS DECIMAL(14,3)) > 0')
            ->lockForUpdate()
            ->orderBy($item->track_expiry ? 'expires_at' : 'created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $remaining = MoneyMath::max($quantity, '0');
        $allocations = [];

        foreach ($lots as $lot) {
            if (MoneyMath::isZero($remaining)) {
                break;
            }

            if ($item->track_expiry && $lot->expires_at !== null && $lot->expires_at->isPast()) {
                continue;
            }

            $take = MoneyMath::compare($lot->available_quantity, $remaining) >= 0
                ? $remaining
                : $lot->available_quantity;

            $newAvailable = MoneyMath::sub($lot->available_quantity, $take, 3);

            if (MoneyMath::isNegative($newAvailable, 3)) {
                if (! $allowNegative) {
                    throw new NegativeStockException;
                }

                $newAvailable = '0';
            }

            $lot->update([
                'available_quantity' => $newAvailable,
                'status' => MoneyMath::isZero($newAvailable, 3)
                    ? InventoryLotStatus::Depleted
                    : InventoryLotStatus::Available,
            ]);

            $this->recordMovement(
                $item,
                $warehouse,
                $lot->warehouseLocation,
                $lot,
                MoneyMath::mul('-1', $take, 3),
                $lot->unit_cost,
                $user,
                $movementType,
                $referenceType,
                $referenceId,
                $reason,
            );

            $allocations[] = ['lot' => $lot, 'quantity' => $take, 'unit_cost' => (string) $lot->unit_cost];
            $remaining = MoneyMath::sub($remaining, $take, 3);
        }

        $this->recomputeBalance($item, $warehouse, null);

        return $allocations;
    }

    /**
     * Append an immutable ledger row.
     */
    public function recordMovement(
        InventoryItem $item,
        Warehouse $warehouse,
        ?WarehouseLocation $location,
        ?InventoryLot $lot,
        string|int|float $quantity,
        string|int|float $unitCost,
        User $user,
        string $movementType,
        ?string $referenceType,
        ?int $referenceId,
        ?string $reason,
    ): InventoryMovement {
        return InventoryMovement::query()->create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $item->company_id,
            'branch_id' => $warehouse->branch_id,
            'warehouse_id' => $warehouse->id,
            'warehouse_location_id' => $location?->id,
            'inventory_item_id' => $item->id,
            'inventory_lot_id' => $lot?->id,
            'type' => $movementType,
            'quantity' => (string) $quantity,
            'unit_cost' => (string) $unitCost,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'performed_by' => $user->id,
            'occurred_at' => now(),
            'reason' => $reason,
        ]);
    }

    /**
     * Recompute a balance row from the lot projections. The balance is
     * derived, never an independent source of truth. in_transit is managed
     * separately by transfer ship/receive operations.
     */
    public function recomputeBalance(InventoryItem $item, Warehouse $warehouse, ?WarehouseLocation $location): InventoryBalance
    {
        $lots = InventoryLot::query()
            ->where('company_id', $item->company_id)
            ->where('inventory_item_id', $item->id)
            ->where('warehouse_id', $warehouse->id)
            ->when($location !== null, fn ($q) => $q->where('warehouse_location_id', $location->id))
            ->get();

        $onHand = '0';
        $available = '0';
        $reserved = '0';
        $quarantined = '0';
        $totalValue = '0';

        foreach ($lots as $lot) {
            $usable = MoneyMath::add(MoneyMath::add($lot->available_quantity, $lot->reserved_quantity, 3), $lot->quarantined_quantity, 3);
            $onHand = MoneyMath::add($onHand, $usable, 3);
            $available = MoneyMath::add($available, $lot->available_quantity, 3);
            $reserved = MoneyMath::add($reserved, $lot->reserved_quantity, 3);
            $quarantined = MoneyMath::add($quarantined, $lot->quarantined_quantity, 3);
            $totalValue = MoneyMath::add($totalValue, MoneyMath::mul($usable, $lot->unit_cost, 2), 2);
        }

        $averageCost = MoneyMath::isZero($onHand, 3) ? '0' : MoneyMath::div($totalValue, $onHand, 2);

        return InventoryBalance::query()->updateOrCreate(
            [
                'company_id' => $item->company_id,
                'warehouse_id' => $warehouse->id,
                'inventory_item_id' => $item->id,
                'warehouse_location_id' => $location?->id,
            ],
            [
                'branch_id' => $warehouse->branch_id,
                'on_hand' => $onHand,
                'reserved' => $reserved,
                'available' => $available,
                'quarantined' => $quarantined,
                'average_cost' => $averageCost,
                'last_movement_at' => now(),
            ],
        );
    }

    /**
     * Mark lots whose expiry has passed as expired and remove their
     * remaining availability from the ledger. Returns the number of lots
     * expired.
     */
    public function expireExpiredLots(User $user, ?InventoryItem $item = null): int
    {
        $expired = InventoryLot::query()
            ->where('status', InventoryLotStatus::Available)
            ->whereNotNull('expires_at')
            ->whereDate('expires_at', '<', now()->toDateString())
            ->when($item !== null, fn ($q) => $q->where('inventory_item_id', $item->id))
            ->get();

        foreach ($expired as $lot) {
            $quantity = (string) $lot->available_quantity;

            $lot->update([
                'available_quantity' => '0',
                'status' => InventoryLotStatus::Expired,
            ]);

            $this->recordMovement(
                $lot->inventoryItem,
                $lot->warehouse,
                $lot->warehouseLocation,
                $lot,
                MoneyMath::mul('-1', $quantity, 3),
                $lot->unit_cost,
                $user,
                InventoryMovementType::Expire->value,
                null,
                null,
                'Lot expired',
            );

            $this->recomputeBalance($lot->inventoryItem, $lot->warehouse, $lot->warehouseLocation);
        }

        return $expired->count();
    }
}
