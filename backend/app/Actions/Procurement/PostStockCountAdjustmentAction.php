<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\InventoryMovementType;
use App\Enums\StockCountStatus;
use App\Exceptions\Procurement\InvalidStockCountTransitionException;
use App\Models\InventoryLot;
use App\Models\StockCount;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Inventory\InventoryAvailabilityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PostStockCountAdjustmentAction
{
    public function __construct(
        private readonly InventoryAvailabilityService $availability,
        private readonly AuditService $audit,
    ) {}

    /**
     * Post approved count adjustments into the ledger. Positive variances
     * add stock, negative variances consume stock (FEFO/FIFO), always
     * through immutable count movements.
     */
    public function execute(StockCount $count, User $user): StockCount
    {
        if ($count->status !== StockCountStatus::Approved) {
            throw new InvalidStockCountTransitionException('Only approved stock counts can be posted.');
        }

        return DB::transaction(function () use ($count, $user): StockCount {
            $count = $count->fresh();
            $warehouse = $count->warehouse;

            foreach ($count->lines()->with('inventoryItem', 'inventoryLot')->lockForUpdate()->get() as $line) {
                $variance = (string) $line->variance_quantity;

                if (bccomp($variance, '0', 3) === 0) {
                    continue;
                }

                $item = $line->inventoryItem;

                if (bccomp($variance, '0', 3) > 0) {
                    // Positive variance: stock added.
                    $lot = $line->inventoryLot;

                    if ($lot === null || ! in_array($lot->status->value, ['available', 'depleted'], true)) {
                        $lot = $this->createAdjustmentLot($line, $variance);
                    } else {
                        $lot->update([
                            'available_quantity' => bcadd((string) $lot->available_quantity, $variance, 3),
                            'status' => 'available',
                        ]);
                    }

                    $this->availability->recordMovement(
                        $item,
                        $warehouse,
                        $line->inventoryLot?->warehouseLocation,
                        $lot,
                        $variance,
                        (string) ($line->inventoryLot?->unit_cost ?? '0'),
                        $user,
                        InventoryMovementType::Count->value,
                        'stock_count',
                        $count->id,
                        'Stock count '.$count->count_number,
                    );
                } else {
                    // Negative variance: consume stock.
                    $this->availability->consume(
                        $item,
                        $warehouse,
                        bcsub('0', $variance, 3),
                        $user,
                        InventoryMovementType::Count->value,
                        'stock_count',
                        $count->id,
                        'Stock count '.$count->count_number,
                    );
                }
            }

            $count->update([
                'status' => StockCountStatus::Posted->value,
                'completed_at' => now(),
            ]);

            $this->audit->record($user, 'stock_count.posted', 'stock_count', $count->id, $count->uuid, [
                'number' => $count->count_number,
            ]);

            return $count->fresh(['lines.inventoryItem']);
        });
    }

    private function createAdjustmentLot($line, string $variance): InventoryLot
    {
        return InventoryLot::query()->create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $line->stockCount->company_id,
            'inventory_item_id' => $line->inventory_item_id,
            'warehouse_id' => $line->stockCount->warehouse_id,
            'warehouse_location_id' => $line->inventoryLot?->warehouse_location_id,
            'goods_receipt_line_id' => null,
            'medication_batch_id' => null,
            'lot_number' => 'ADJ-'.$line->stockCount->count_number,
            'batch_number' => null,
            'manufactured_at' => null,
            'expires_at' => null,
            'received_quantity' => $variance,
            'available_quantity' => $variance,
            'reserved_quantity' => '0',
            'quarantined_quantity' => '0',
            'unit_cost' => (string) ($line->inventoryLot?->unit_cost ?? '0'),
            'status' => 'available',
        ]);
    }
}
