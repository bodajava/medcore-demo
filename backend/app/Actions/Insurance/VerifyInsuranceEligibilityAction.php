<?php

declare(strict_types=1);

namespace App\Actions\Insurance;

use App\Enums\EligibilityCheckStatus;
use App\Models\Encounter;
use App\Models\InsuranceEligibilityCheck;
use App\Models\PatientInsurancePolicy;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Insurance\InsurancePatientResponsibilityService;
use Illuminate\Support\Str;

class VerifyInsuranceEligibilityAction
{
    public function __construct(
        private readonly InsurancePatientResponsibilityService $responsibility,
        private readonly AuditService $audit,
    ) {}

    public function execute(
        PatientInsurancePolicy $policy,
        ?Encounter $encounter,
        ?int $branchId,
        ?User $user = null,
    ): InsuranceEligibilityCheck {
        $plan = $policy->plan;
        $year = (int) now()->year;

        $isEligible = $policy->isActiveOn(now()->toDateString())
            && $plan !== null
            && in_array($plan->status->value, ['active'], true);

        $check = InsuranceEligibilityCheck::query()->create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $policy->company_id,
            'branch_id' => $branchId,
            'patient_insurance_policy_id' => $policy->id,
            'encounter_id' => $encounter?->id,
            'checked_at' => now(),
            'checked_by' => $user?->id,
            'status' => $isEligible ? EligibilityCheckStatus::Eligible : EligibilityCheckStatus::Ineligible,
            'coverage_percentage' => $plan?->coverage_percentage,
            'remaining_limit' => $plan?->annual_limit !== null
                ? max(0.0, round((float) $plan->annual_limit - $this->responsibility->annualClaimedForPolicy($policy->id, $year), 2))
                : null,
            'deductible_remaining' => $plan !== null
                ? $this->responsibility->deductibleRemainingForPolicy($policy->id, $plan, $year)
                : null,
            'response_code' => $isEligible ? 'ELIGIBLE' : 'INELIGIBLE',
            'response_summary' => $isEligible
                ? 'Coverage verified for the active policy.'
                : 'Policy or plan is not active for the current date.',
            'raw_response_path' => null,
            'expires_at' => now()->addDays((int) config('insurance.eligibility_ttl_days', 30)),
        ]);

        $this->audit->record(
            $user,
            'eligibility.checked',
            'insurance_eligibility_check',
            $check->id,
            $check->uuid,
            [
                'policy_uuid' => $policy->uuid,
                'status' => $check->status->value,
                'expires_at' => $check->expires_at?->toIso8601String(),
            ],
        );

        return $check->fresh();
    }
}
