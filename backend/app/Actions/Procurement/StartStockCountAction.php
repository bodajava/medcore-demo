<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\StockCountStatus;
use App\Models\InventoryLot;
use App\Models\StockCount;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Audit\AuditService;
use App\Services\DocumentNumberService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StartStockCountAction
{
    public function __construct(
        private readonly DocumentNumberService $numbers,
        private readonly AuditService $audit,
    ) {}

    /**
     * Start a stock count for a warehouse and snapshot the current system
     * quantities. Lot-tracked items are snapshotted per lot; other items per
     * item.
     *
     * @param  array{
     *     type?: string|null,
     *     inventory_item_ids?: array<int>|null,
     * }  $data
     */
    public function execute(Warehouse $warehouse, array $data, User $user): StockCount
    {
        return DB::transaction(function () use ($warehouse, $data, $user): StockCount {
            $count = StockCount::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $warehouse->company_id,
                'branch_id' => $warehouse->branch_id,
                'warehouse_id' => $warehouse->id,
                'count_number' => $this->numbers->generate('SC', 'stock_counts'),
                'type' => $data['type'] ?? 'full',
                'status' => StockCountStatus::InProgress->value,
                'started_at' => now(),
                'created_by' => $user->id,
            ]);

            $balances = $warehouse->balances()
                ->with('inventoryItem')
                ->when(isset($data['inventory_item_ids']) && $data['inventory_item_ids'] !== [], function ($q) use ($data) {
                    $q->whereIn('inventory_item_id', $data['inventory_item_ids']);
                })
                ->get();

            foreach ($balances as $balance) {
                $item = $balance->inventoryItem;

                if ($item->track_lots || $item->track_expiry) {
                    $lots = InventoryLot::query()
                        ->where('company_id', $warehouse->company_id)
                        ->where('warehouse_id', $warehouse->id)
                        ->where('inventory_item_id', $item->id)
                        ->where('status', 'available')
                        ->get();

                    foreach ($lots as $lot) {
                        $count->lines()->create([
                            'inventory_item_id' => $item->id,
                            'inventory_lot_id' => $lot->id,
                            'system_quantity' => $lot->available_quantity,
                            'counted_quantity' => null,
                            'variance_quantity' => null,
                            'variance_value' => null,
                            'notes' => null,
                        ]);
                    }
                } else {
                    $count->lines()->create([
                        'inventory_item_id' => $item->id,
                        'inventory_lot_id' => null,
                        'system_quantity' => $balance->on_hand,
                        'counted_quantity' => null,
                        'variance_quantity' => null,
                        'variance_value' => null,
                        'notes' => null,
                    ]);
                }
            }

            $this->audit->record($user, 'stock_count.started', 'stock_count', $count->id, $count->uuid, [
                'number' => $count->count_number,
                'warehouse' => $warehouse->code,
            ]);

            return $count->load('lines.inventoryItem');
        });
    }
}
