<?php

declare(strict_types=1);

namespace App\Actions\Laboratory;

use App\Enums\LabItemStatus;
use App\Enums\LabOrderStatus;
use App\Enums\LabResultFlag;
use App\Exceptions\Laboratory\InvalidLabTransitionException;
use App\Models\LabOrder;
use App\Models\LabOrderItem;
use App\Models\LabResult;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SubmitLabResultsAction
{
    /**
     * @param  array<int, array{
     *     lab_order_item_id: int,
     *     parameter: string,
     *     value: string,
     *     numeric_value?: string|float|null,
     *     unit?: string|null,
     *     reference_low?: string|float|null,
     *     reference_high?: string|float|null,
     *     flag?: string,
     *     notes?: string|null,
     * }>  $results
     */
    public function execute(LabOrder $order, array $results, User $user): LabOrder
    {
        if (! in_array($order->status, [LabOrderStatus::Collected, LabOrderStatus::Processing], true)) {
            throw new InvalidLabTransitionException('Results can only be submitted for collected lab orders.');
        }

        return DB::transaction(function () use ($order, $results, $user): LabOrder {
            $submittedItemIds = [];

            foreach ($results as $result) {
                /** @var LabOrderItem $item */
                $item = $order->items()->findOrFail($result['lab_order_item_id']);

                if (! in_array($item->status, [LabItemStatus::Collected, LabItemStatus::Processing], true)) {
                    throw new InvalidLabTransitionException('Only collected items can receive results.');
                }

                LabResult::query()->create([
                    'lab_order_item_id' => $item->id,
                    'parameter' => $result['parameter'],
                    'value' => $result['value'],
                    'numeric_value' => $result['numeric_value'] ?? null,
                    'unit' => $result['unit'] ?? null,
                    'reference_low' => $result['reference_low'] ?? null,
                    'reference_high' => $result['reference_high'] ?? null,
                    'flag' => LabResultFlag::from($result['flag'] ?? LabResultFlag::Normal->value),
                    'notes' => $result['notes'] ?? null,
                    'entered_by' => $user->id,
                ]);

                $item->update([
                    'status' => LabItemStatus::Resulted,
                    'resulted_at' => now(),
                ]);

                $submittedItemIds[] = $item->id;
            }

            $allResulted = $order->items->whereNotIn('id', $submittedItemIds)
                ->every(fn (LabOrderItem $item): bool => in_array($item->status, [LabItemStatus::Resulted, LabItemStatus::Verified], true));

            $order->update(['status' => $allResulted ? LabOrderStatus::Resulted : LabOrderStatus::Processing]);

            return $order->fresh();
        });
    }
}
