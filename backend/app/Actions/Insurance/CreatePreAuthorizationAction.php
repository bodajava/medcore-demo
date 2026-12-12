<?php

declare(strict_types=1);

namespace App\Actions\Insurance;

use App\Enums\PreAuthorizationStatus;
use App\Models\Encounter;
use App\Models\InsurancePreAuthorization;
use App\Models\PatientInsurancePolicy;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\DocumentNumberService;
use Illuminate\Support\Str;

class CreatePreAuthorizationAction
{
    public function __construct(
        private readonly DocumentNumberService $numbers,
        private readonly AuditService $audit,
    ) {}

    public function execute(
        PatientInsurancePolicy $policy,
        array $data,
        ?Encounter $encounter = null,
        ?User $user = null,
    ): InsurancePreAuthorization {
        $preAuthorization = InsurancePreAuthorization::query()->create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $policy->company_id,
            'branch_id' => $data['branch_id'] ?? null,
            'patient_id' => $policy->patient_id,
            'patient_insurance_policy_id' => $policy->id,
            'encounter_id' => $encounter?->id,
            'requested_by' => $user?->id,
            'pre_authorization_number' => $this->numbers->generate('PA', 'insurance_pre_authorizations'),
            'service_type' => $data['service_type'],
            'requested_amount' => $data['requested_amount'],
            'requested_at' => now(),
            'notes' => $data['notes'] ?? null,
            'status' => PreAuthorizationStatus::Draft,
        ]);

        $this->audit->record(
            $user,
            'preauthorization.created',
            'insurance_pre_authorization',
            $preAuthorization->id,
            $preAuthorization->uuid,
            [
                'pre_authorization_number' => $preAuthorization->pre_authorization_number,
                'patient_uuid' => $policy->patient?->uuid,
                'service_type' => $preAuthorization->service_type,
                'requested_amount' => $preAuthorization->requested_amount,
            ],
        );

        return $preAuthorization->fresh();
    }
}
