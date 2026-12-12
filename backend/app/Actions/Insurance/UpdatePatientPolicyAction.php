<?php

declare(strict_types=1);

namespace App\Actions\Insurance;

use App\Exceptions\Insurance\CrossTenantInsuranceReferenceException;
use App\Models\InsurancePlan;
use App\Models\PatientInsurancePolicy;
use App\Models\User;
use App\Services\Audit\AuditService;

class UpdatePatientPolicyAction
{
    public function __construct(private readonly AuditService $audit) {}

    public function execute(PatientInsurancePolicy $policy, array $data, ?User $user = null): PatientInsurancePolicy
    {
        $plan = InsurancePlan::query()
            ->where('uuid', $data['plan_uuid'])
            ->where('company_id', $policy->company_id)
            ->first();

        if ($plan === null) {
            throw new CrossTenantInsuranceReferenceException('Insurance plan must belong to the same company as the policy.');
        }

        $policy->update([
            'insurance_plan_id' => $plan->id,
            'member_number' => $data['member_number'],
            'policy_number' => $data['policy_number'],
            'group_number' => $data['group_number'] ?? null,
            'holder_name' => $data['holder_name'],
            'holder_relationship' => $data['holder_relationship'],
            'effective_from' => $data['effective_from'],
            'effective_to' => $data['effective_to'] ?? null,
            'is_primary' => $data['is_primary'] ?? $policy->is_primary,
        ]);

        $this->audit->record(
            $user,
            'policy.updated',
            'patient_insurance_policy',
            $policy->id,
            $policy->uuid,
            [
                'patient_uuid' => $policy->patient?->uuid,
                'plan_code' => $plan->code,
                'is_primary' => $policy->is_primary,
            ],
        );

        return $policy->fresh();
    }
}
