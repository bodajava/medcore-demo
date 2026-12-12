<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\StockCountStatus;
use App\Exceptions\Procurement\InvalidStockCountTransitionException;
use App\Models\StockCount;
use App\Models\User;
use App\Services\Audit\AuditService;
use Illuminate\Support\Facades\DB;

class SubmitStockCountAction
{
    public function __construct(private readonly AuditService $audit) {}

    /**
     * Submit counted quantities. Variances are computed server-side at lot
     * or average cost; posting still requires approval.
     *
     * @param  array<int, array{line_id: int, counted_quantity: string|float, notes?: string|null}>  $entries
     */
    public function execute(StockCount $count, array $entries, User $user): StockCount
    {
        if ($count->status !== StockCountStatus::InProgress) {
            throw new InvalidStockCountTransitionException('Only in-progress stock counts can be submitted.');
        }

        return DB::transaction(function () use ($count, $entries, $user): StockCount {
            foreach ($count->lines()->with('inventoryItem')->lockForUpdate()->get() as $line) {
                $entry = null;

                foreach ($entries as $item) {
                    if ((int) $item['line_id'] === $line->id) {
                        $entry = $item;

                        break;
                    }
                }

                if ($entry === null || $entry['counted_quantity'] === null) {
                    throw new InvalidStockCountTransitionException("Missing counted quantity for line {$line->id}.");
                }

                $system = (string) $line->system_quantity;
                $counted = (string) $entry['counted_quantity'];
                $variance = bcsub($counted, $system, 3);

                $unitCost = $this->resolveUnitCost($line);

                $line->update([
                    'counted_quantity' => $counted,
                    'variance_quantity' => $variance,
                    'variance_value' => bcmul($variance, $unitCost, 2),
                    'notes' => $entry['notes'] ?? $line->notes,
                ]);
            }

            $count->update([
                'status' => StockCountStatus::Submitted->value,
                'completed_at' => now(),
            ]);

            $this->audit->record($user, 'stock_count.submitted', 'stock_count', $count->id, $count->uuid, [
                'number' => $count->count_number,
            ]);

            return $count->fresh(['lines.inventoryItem']);
        });
    }

    private function resolveUnitCost($line): string
    {
        if ($line->inventory_lot_id !== null && $line->inventoryLot !== null) {
            return (string) $line->inventoryLot->unit_cost;
        }

        $balance = $line->inventoryItem->balances()
            ->where('warehouse_id', $line->stockCount->warehouse_id)
            ->first();

        return $balance !== null ? (string) $balance->average_cost : '0';
    }
}
