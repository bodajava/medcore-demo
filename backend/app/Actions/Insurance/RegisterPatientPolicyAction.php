<?php

declare(strict_types=1);

namespace App\Actions\Insurance;

use App\Enums\PatientInsurancePolicyStatus;
use App\Exceptions\Insurance\CrossTenantInsuranceReferenceException;
use App\Models\InsurancePlan;
use App\Models\Patient;
use App\Models\PatientInsurancePolicy;
use App\Models\User;
use App\Services\Audit\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegisterPatientPolicyAction
{
    public function __construct(private readonly AuditService $audit) {}

    public function execute(Patient $patient, array $data, ?User $user = null): PatientInsurancePolicy
    {
        $plan = InsurancePlan::query()
            ->where('uuid', $data['plan_uuid'])
            ->where('company_id', $patient->company_id)
            ->first();

        if ($plan === null) {
            throw new CrossTenantInsuranceReferenceException('Insurance plan must belong to the same company as the patient.');
        }

        $isPrimary = (bool) ($data['is_primary'] ?? false);

        return DB::transaction(function () use ($patient, $plan, $data, $isPrimary, $user): PatientInsurancePolicy {
            if ($isPrimary) {
                $this->demoteExistingPrimary($patient);
            }

            $policy = PatientInsurancePolicy::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $patient->company_id,
                'patient_id' => $patient->id,
                'insurance_plan_id' => $plan->id,
                'member_number' => $data['member_number'],
                'policy_number' => $data['policy_number'],
                'group_number' => $data['group_number'] ?? null,
                'holder_name' => $data['holder_name'],
                'holder_relationship' => $data['holder_relationship'],
                'effective_from' => $data['effective_from'],
                'effective_to' => $data['effective_to'] ?? null,
                'is_primary' => $isPrimary,
                'status' => PatientInsurancePolicyStatus::Active,
                'created_by' => $user?->id,
            ]);

            $this->audit->record(
                $user,
                'policy.created',
                'patient_insurance_policy',
                $policy->id,
                $policy->uuid,
                [
                    'patient_uuid' => $patient->uuid,
                    'plan_code' => $plan->code,
                    'is_primary' => $policy->is_primary,
                ],
            );

            return $policy->fresh();
        });
    }

    /**
     * Ensure exactly one active primary policy per patient under concurrency:
     * the existing primary (if any) is demoted inside the same transaction
     * that inserts the new one.
     */
    private function demoteExistingPrimary(Patient $patient): void
    {
        $existing = PatientInsurancePolicy::query()
            ->where('company_id', $patient->company_id)
            ->where('patient_id', $patient->id)
            ->where('is_primary', true)
            ->where('status', PatientInsurancePolicyStatus::Active->value)
            ->lockForUpdate()
            ->get();

        foreach ($existing as $policy) {
            $policy->update(['is_primary' => false]);
        }
    }
}
