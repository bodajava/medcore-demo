<?php

declare(strict_types=1);

namespace App\Actions\Laboratory;

use App\Enums\LabItemStatus;
use App\Enums\LabOrderStatus;
use App\Enums\LabResultFlag;
use App\Events\Laboratory\LabResultAmended;
use App\Exceptions\Laboratory\VerifiedResultImmutableException;
use App\Models\LabResult;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AmendLabResultAction
{
    /**
     * Amending a verified result creates a new unverified copy; the order and
     * the affected item return to "resulted" until the amendment is re-verified.
     *
     * @param  array{
     *     value: string,
     *     numeric_value?: string|float|null,
     *     unit?: string|null,
     *     reference_low?: string|float|null,
     *     reference_high?: string|float|null,
     *     flag?: string,
     *     notes?: string|null,
     * }  $data
     */
    public function execute(LabResult $original, array $data, User $user): LabResult
    {
        if ($original->verified_at === null) {
            throw new VerifiedResultImmutableException('Only verified results can be amended.');
        }

        return DB::transaction(function () use ($original, $data, $user): LabResult {
            $amended = LabResult::query()->create([
                'lab_order_item_id' => $original->lab_order_item_id,
                'parameter' => $original->parameter,
                'value' => $data['value'],
                'numeric_value' => $data['numeric_value'] ?? null,
                'unit' => $data['unit'] ?? $original->unit,
                'reference_low' => $data['reference_low'] ?? $original->reference_low,
                'reference_high' => $data['reference_high'] ?? $original->reference_high,
                'flag' => LabResultFlag::from($data['flag'] ?? LabResultFlag::Normal->value),
                'notes' => $data['notes'] ?? null,
                'entered_by' => $user->id,
                'is_amended' => true,
                'supersedes_result_id' => $original->id,
            ]);

            $item = $original->labOrderItem;
            $item->update([
                'status' => LabItemStatus::Resulted,
                'verified_at' => null,
                'verified_by' => null,
            ]);

            $order = $item->labOrder;
            if (in_array($order->status, [LabOrderStatus::Verified, LabOrderStatus::Completed], true)) {
                $order->update([
                    'status' => LabOrderStatus::Resulted,
                    'completed_at' => null,
                ]);
            }

            event(new LabResultAmended($original->fresh(), $amended->fresh(), $user));

            return $amended->fresh();
        });
    }
}
