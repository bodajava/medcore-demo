<?php

declare(strict_types=1);

namespace App\Actions\Insurance;

use App\Enums\PatientInsurancePolicyStatus;
use App\Models\PatientInsurancePolicy;
use App\Models\User;
use App\Services\Audit\AuditService;

class DeactivatePatientPolicyAction
{
    public function __construct(private readonly AuditService $audit) {}

    public function execute(PatientInsurancePolicy $policy, ?User $user = null): PatientInsurancePolicy
    {
        $policy->update([
            'status' => PatientInsurancePolicyStatus::Cancelled,
            'is_primary' => false,
        ]);

        $this->audit->record(
            $user,
            'policy.deactivated',
            'patient_insurance_policy',
            $policy->id,
            $policy->uuid,
            ['patient_uuid' => $policy->patient?->uuid],
        );

        return $policy->fresh();
    }
}
