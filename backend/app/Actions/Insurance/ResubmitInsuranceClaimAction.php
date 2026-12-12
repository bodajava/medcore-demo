<?php

declare(strict_types=1);

namespace App\Actions\Insurance;

use App\Enums\InsuranceClaimLineStatus;
use App\Enums\InsuranceClaimStatus;
use App\Exceptions\Insurance\InvalidClaimTransitionException;
use App\Models\InsuranceClaim;
use App\Models\InsuranceClaimLine;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\DocumentNumberService;
use App\Services\Insurance\InsuranceClaimStateMachine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ResubmitInsuranceClaimAction
{
    public function __construct(
        private readonly InsuranceClaimStateMachine $machine,
        private readonly DocumentNumberService $numbers,
        private readonly AuditService $audit,
    ) {}

    public function execute(InsuranceClaim $parent, ?User $user = null): InsuranceClaim
    {
        return DB::transaction(function () use ($parent, $user): InsuranceClaim {
            /** @var InsuranceClaim $lockedParent */
            $lockedParent = InsuranceClaim::query()->whereKey($parent->id)->lockForUpdate()->firstOrFail();

            $this->machine->assert($lockedParent->status, InsuranceClaimStatus::Resubmitted);

            $child = InsuranceClaim::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $lockedParent->company_id,
                'branch_id' => $lockedParent->branch_id,
                'patient_id' => $lockedParent->patient_id,
                'invoice_id' => $lockedParent->invoice_id,
                'payer_id' => $lockedParent->payer_id,
                'plan_id' => $lockedParent->plan_id,
                'patient_policy_id' => $lockedParent->patient_policy_id,
                'encounter_id' => $lockedParent->encounter_id,
                'pre_authorization_id' => $lockedParent->pre_authorization_id,
                'claim_number' => $this->numbers->generate('CLM', 'insurance_claims'),
                'claim_type' => $lockedParent->claim_type,
                'provider' => $lockedParent->provider,
                'status' => InsuranceClaimStatus::Draft,
                'version' => (int) $lockedParent->version + 1,
                'parent_claim_id' => $lockedParent->id,
                'submitted_amount' => '0.00',
            ]);

            $totalClaimed = $this->createLinesFromParent($child, $lockedParent);

            $child->update([
                'submitted_amount' => (string) $totalClaimed,
                'total_claimed' => (string) $totalClaimed,
            ]);

            $lockedParent->update([
                'status' => InsuranceClaimStatus::Resubmitted,
                'updated_by' => $user?->id,
            ]);

            $this->audit->record(
                $user,
                'claim.resubmitted',
                'insurance_claim',
                $lockedParent->id,
                $lockedParent->uuid,
                [
                    'claim_number' => $lockedParent->claim_number,
                    'resubmission_claim_number' => $child->claim_number,
                    'version' => $child->version,
                ],
            );

            return $child->fresh();
        });
    }

    /**
     * Only denied and partially accepted line amounts are carried forward.
     * Fully accepted lines are excluded from the resubmission.
     */
    private function createLinesFromParent(InsuranceClaim $child, InsuranceClaim $parent): float
    {
        $total = 0.0;

        $parent->lines()->whereIn('status', [
            InsuranceClaimLineStatus::Denied->value,
            InsuranceClaimLineStatus::PartiallyAccepted->value,
        ])->get()->each(function (InsuranceClaimLine $line) use ($child, &$total): void {
            $approved = (float) ($line->approved_amount ?? 0);
            $claimed = round((float) $line->claimed_amount - $approved, 2);

            if ($claimed <= 0) {
                return;
            }

            $total += $claimed;

            InsuranceClaimLine::query()->create([
                'uuid' => (string) Str::uuid(),
                'insurance_claim_id' => $child->id,
                'invoice_item_id' => $line->invoice_item_id,
                'service_code' => $line->service_code,
                'description' => $line->description,
                'quantity' => (string) $line->quantity,
                'unit_price' => (string) $line->unit_price,
                'claimed_amount' => (string) $claimed,
                'status' => InsuranceClaimLineStatus::Pending,
            ]);
        });

        if ($total <= 0) {
            throw new InvalidClaimTransitionException('Nothing remains to resubmit on this claim.');
        }

        return round($total, 2);
    }
}
