<?php

declare(strict_types=1);

namespace App\Actions\Insurance;

use App\Enums\PatientInsurancePolicyStatus;
use App\Exceptions\Insurance\PolicyNotActiveException;
use App\Models\PatientInsurancePolicy;
use App\Models\User;
use App\Services\Audit\AuditService;

class VerifyPatientPolicyAction
{
    public function __construct(private readonly AuditService $audit) {}

    public function execute(PatientInsurancePolicy $policy, ?User $user = null): PatientInsurancePolicy
    {
        if ($policy->status !== PatientInsurancePolicyStatus::Active) {
            throw new PolicyNotActiveException('Only active policies can be verified.');
        }

        $policy->update([
            'verified_at' => now(),
            'verified_by' => $user?->id,
        ]);

        $this->audit->record(
            $user,
            'policy.verified',
            'patient_insurance_policy',
            $policy->id,
            $policy->uuid,
            ['patient_uuid' => $policy->patient?->uuid],
        );

        return $policy->fresh();
    }
}
