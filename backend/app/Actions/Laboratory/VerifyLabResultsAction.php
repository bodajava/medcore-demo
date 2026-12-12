<?php

declare(strict_types=1);

namespace App\Actions\Laboratory;

use App\Enums\LabItemStatus;
use App\Enums\LabOrderStatus;
use App\Enums\LabResultFlag;
use App\Events\Laboratory\LabResultVerified;
use App\Exceptions\Laboratory\InvalidLabTransitionException;
use App\Exceptions\Laboratory\VerifiedResultImmutableException;
use App\Models\LabOrder;
use App\Models\LabResult;
use App\Models\User;

class VerifyLabResultsAction
{
    /**
     * @param  non-empty-array<int, int>  $resultIds
     */
    public function execute(LabOrder $order, array $resultIds, User $user): LabOrder
    {
        if (! in_array($order->status, [LabOrderStatus::Resulted, LabOrderStatus::Processing], true)) {
            throw new InvalidLabTransitionException('Only resulted lab orders can be verified.');
        }

        $results = LabResult::query()
            ->whereIn('id', $resultIds)
            ->whereHas('labOrderItem', fn ($q) => $q->where('lab_order_id', $order->id))
            ->get();

        if ($results->count() !== count($resultIds)) {
            throw new InvalidLabTransitionException('One or more results do not belong to this lab order.');
        }

        $itemIds = [];

        foreach ($results as $result) {
            if ($result->verified_at !== null) {
                throw new VerifiedResultImmutableException('Already verified results cannot be verified again.');
            }

            $result->update([
                'verified_by' => $user->id,
                'verified_at' => now(),
            ]);

            $itemIds[] = $result->lab_order_item_id;

            event(new LabResultVerified($result->fresh(), $user, $result->flag === LabResultFlag::Critical));
        }

        $order->items()->whereIn('id', $itemIds)->update([
            'status' => LabItemStatus::Verified,
            'verified_at' => now(),
            'verified_by' => $user->id,
        ]);

        $allVerified = $order->items()->where('status', '!=', LabItemStatus::Verified)->count() === 0;

        $order->update([
            'status' => $allVerified ? LabOrderStatus::Verified : $order->status,
            'completed_at' => $allVerified ? now() : null,
        ]);

        return $order->fresh();
    }
}
