<?php

declare(strict_types=1);

namespace App\Actions\Insurance;

use App\Enums\InsuranceClaimLineStatus;
use App\Enums\InsuranceClaimStatus;
use App\Exceptions\Insurance\ClaimLineTotalsException;
use App\Exceptions\Insurance\InvalidClaimTransitionException;
use App\Models\InsuranceClaim;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Insurance\InsuranceClaimStateMachine;
use App\Services\Insurance\InsurancePatientResponsibilityService;
use Illuminate\Support\Facades\DB;

class AdjudicateInsuranceClaimAction
{
    public function __construct(
        private readonly InsuranceClaimStateMachine $machine,
        private readonly InsurancePatientResponsibilityService $responsibility,
        private readonly AuditService $audit,
    ) {}

    public function execute(InsuranceClaim $claim, array $lineDecisions, ?string $explicitDecision, User $user): InsuranceClaim
    {
        return DB::transaction(function () use ($claim, $lineDecisions, $explicitDecision, $user): InsuranceClaim {
            /** @var InsuranceClaim $locked */
            $locked = InsuranceClaim::query()->whereKey($claim->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== InsuranceClaimStatus::UnderReview) {
                throw new InvalidClaimTransitionException(
                    sprintf('Insurance claim cannot be adjudicated from %s.', $locked->status->value),
                );
            }

            $lines = $locked->lines()->get()->keyBy('uuid');

            $totalApproved = 0.0;
            $totalDenied = 0.0;

            foreach ($lineDecisions as $decision) {
                $line = $lines->get($decision['line_uuid']);

                if ($line === null) {
                    throw new InvalidClaimTransitionException('Adjudication line does not belong to this claim.');
                }

                $approved = round((float) $decision['approved_amount'], 2);
                $denied = round((float) $decision['denied_amount'], 2);

                if ($approved < 0 || $denied < 0) {
                    throw new ClaimLineTotalsException('Adjudication amounts cannot be negative.');
                }

                if ($approved + $denied > round((float) $line->claimed_amount, 2) + 0.009) {
                    throw new ClaimLineTotalsException('Approved plus denied amounts must not exceed the claimed line amount.');
                }

                $line->update([
                    'approved_amount' => (string) $approved,
                    'denied_amount' => (string) $denied,
                    'denial_code' => $denied > 0 ? ($decision['denial_code'] ?? null) : null,
                    'denial_reason' => $denied > 0 ? ($decision['denial_reason'] ?? null) : null,
                    'status' => $this->lineStatus($line->claimed_amount, $approved, $denied),
                ]);

                $totalApproved += $approved;
                $totalDenied += $denied;
            }

            $totalApproved = round($totalApproved, 2);
            $totalDenied = round($totalDenied, 2);

            if ($totalApproved + $totalDenied > round((float) $locked->total_claimed, 2) + 0.009) {
                throw new ClaimLineTotalsException('Approved plus denied totals must not exceed the claimed total.');
            }

            $status = $this->claimStatus($totalApproved, $totalDenied, $explicitDecision);

            if (! $this->machine->can(InsuranceClaimStatus::UnderReview, $status)) {
                throw new InvalidClaimTransitionException(sprintf('Claim cannot be adjudicated to %s.', $status->value));
            }

            $patientResponsibility = $this->responsibility->forClaim($locked, $totalApproved, $totalDenied);

            $locked->update([
                'status' => $status,
                'total_approved' => (string) $totalApproved,
                'total_denied' => (string) $totalDenied,
                'patient_responsibility' => (string) $patientResponsibility,
                'adjudicated_at' => now(),
                'processed_at' => now(),
                'approved_amount' => (string) $totalApproved,
                'rejected_amount' => (string) $totalDenied,
                'rejection_reason' => $status === InsuranceClaimStatus::Denied ? 'Claim denied in adjudication.' : null,
                'updated_by' => $user->id,
            ]);

            $this->audit->record(
                $user,
                'claim.adjudicated',
                'insurance_claim',
                $locked->id,
                $locked->uuid,
                [
                    'claim_number' => $locked->claim_number,
                    'status' => $status->value,
                    'total_approved' => $totalApproved,
                    'total_denied' => $totalDenied,
                ],
            );

            return $locked->fresh();
        });
    }

    private function lineStatus(string $claimed, float $approved, float $denied): InsuranceClaimLineStatus
    {
        $claimedAmount = round((float) $claimed, 2);

        if ($approved >= $claimedAmount - 0.009) {
            return InsuranceClaimLineStatus::Accepted;
        }

        if ($denied >= $claimedAmount - 0.009) {
            return InsuranceClaimLineStatus::Denied;
        }

        return InsuranceClaimLineStatus::PartiallyAccepted;
    }

    private function claimStatus(float $approved, float $denied, ?string $explicitDecision): InsuranceClaimStatus
    {
        if ($explicitDecision === 'resubmission_required') {
            return InsuranceClaimStatus::ResubmissionRequired;
        }

        if ($denied <= 0.009) {
            return InsuranceClaimStatus::Accepted;
        }

        if ($approved <= 0.009) {
            return InsuranceClaimStatus::Denied;
        }

        return InsuranceClaimStatus::PartiallyAccepted;
    }
}
