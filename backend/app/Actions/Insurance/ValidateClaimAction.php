<?php

declare(strict_types=1);

namespace App\Actions\Insurance;

use App\Enums\InsuranceClaimStatus;
use App\Exceptions\Insurance\ClaimTotalsMismatchException;
use App\Exceptions\Insurance\EligibilityExpiredException;
use App\Exceptions\Insurance\PolicyNotActiveException;
use App\Exceptions\Insurance\PreAuthorizationUnavailableException;
use App\Models\InsuranceClaim;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Insurance\InsuranceClaimStateMachine;

class ValidateClaimAction
{
    public function __construct(
        private readonly InsuranceClaimStateMachine $machine,
        private readonly AuditService $audit,
    ) {}

    public function execute(InsuranceClaim $claim, ?User $user = null): InsuranceClaim
    {
        $this->machine->assert($claim->status, InsuranceClaimStatus::Ready);

        $this->assertPolicyActive($claim);
        $this->assertPreAuthorization($claim);
        $this->assertEligibilityNotExpired($claim);
        $this->assertLineTotals($claim);

        if ($claim->status !== InsuranceClaimStatus::Ready) {
            $claim->update(['status' => InsuranceClaimStatus::Ready]);
        }

        $this->audit->record(
            $user,
            'claim.validated',
            'insurance_claim',
            $claim->id,
            $claim->uuid,
            ['claim_number' => $claim->claim_number],
        );

        return $claim->fresh();
    }

    private function assertPolicyActive(InsuranceClaim $claim): void
    {
        $policy = $claim->policy;

        if ($policy === null || ! $policy->isActiveOn(now()->toDateString())) {
            throw new PolicyNotActiveException('The claim policy must be active at validation time.');
        }
    }

    private function assertPreAuthorization(InsuranceClaim $claim): void
    {
        $plan = $claim->plan;

        if ($plan !== null && (bool) $plan->requires_pre_authorization) {
            $preAuthorization = $claim->preAuthorization;

            if ($preAuthorization === null || ! $preAuthorization->isCurrentlyValid()) {
                throw new PreAuthorizationUnavailableException('A valid pre-authorization is required for this claim.');
            }
        }
    }

    private function assertEligibilityNotExpired(InsuranceClaim $claim): void
    {
        $latest = $claim->policy?->eligibilityChecks()
            ->orderByDesc('checked_at')
            ->first();

        if ($latest !== null && $latest->isExpired()) {
            throw new EligibilityExpiredException('Re-run eligibility for this policy before submitting the claim.');
        }
    }

    private function assertLineTotals(InsuranceClaim $claim): void
    {
        $derived = round((float) $claim->lines()->sum('claimed_amount'), 2);
        $declared = round((float) $claim->total_claimed, 2);

        if (abs($derived - $declared) > 0.009) {
            throw new ClaimTotalsMismatchException;
        }
    }
}
