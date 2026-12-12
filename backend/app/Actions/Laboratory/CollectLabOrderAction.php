<?php

declare(strict_types=1);

namespace App\Actions\Laboratory;

use App\Enums\LabItemStatus;
use App\Enums\LabOrderStatus;
use App\Exceptions\Laboratory\InvalidLabTransitionException;
use App\Models\LabOrder;
use Illuminate\Support\Facades\DB;

class CollectLabOrderAction
{
    /**
     * Mark the specimen as collected for the given items.
     *
     * @param  array<int, array{lab_order_item_id: int, specimen_identifier?: string|null}>  $specimens
     */
    public function execute(LabOrder $order, array $specimens): LabOrder
    {
        if ($order->status !== LabOrderStatus::Ordered) {
            throw new InvalidLabTransitionException('Only ordered lab orders can be collected.');
        }

        return DB::transaction(function () use ($order, $specimens): LabOrder {
            foreach ($specimens as $specimen) {
                $item = $order->items()->findOrFail($specimen['lab_order_item_id']);

                if ($item->status !== LabItemStatus::Pending) {
                    throw new InvalidLabTransitionException('Only pending lab order items can be collected.');
                }

                $item->update([
                    'status' => LabItemStatus::Collected,
                    'specimen_identifier' => $specimen['specimen_identifier'] ?? null,
                    'collected_at' => now(),
                ]);
            }

            $order->update([
                'status' => LabOrderStatus::Collected,
                'collected_at' => now(),
            ]);

            return $order->fresh();
        });
    }
}
