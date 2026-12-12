<?php

declare(strict_types=1);

namespace App\Actions\Insurance;

use App\Exceptions\Insurance\CrossTenantInsuranceReferenceException;
use App\Models\InsurancePayer;
use App\Models\InsurancePlan;
use App\Models\User;
use App\Services\Audit\AuditService;

class UpdateInsurancePlanAction
{
    public function __construct(private readonly AuditService $audit) {}

    public function execute(InsurancePlan $plan, array $data, User $user): InsurancePlan
    {
        $payer = InsurancePayer::query()
            ->where('uuid', $data['payer_uuid'])
            ->where('company_id', $plan->company_id)
            ->first();

        if ($payer === null) {
            throw new CrossTenantInsuranceReferenceException('Insurance payer must belong to the active company.');
        }

        $plan->update([
            'insurance_payer_id' => $payer->id,
            'code' => $data['code'],
            'name' => $data['name'],
            'plan_type' => $data['plan_type'],
            'coverage_percentage' => $data['coverage_percentage'],
            'deductible_amount' => $data['deductible_amount'],
            'copay_amount' => $data['copay_amount'],
            'annual_limit' => $data['annual_limit'] ?? null,
            'requires_pre_authorization' => $data['requires_pre_authorization'] ?? false,
            'effective_from' => $data['effective_from'],
            'effective_to' => $data['effective_to'] ?? null,
            'status' => $data['status'],
        ]);

        $this->audit->record(
            $user,
            'plan.updated',
            'insurance_plan',
            $plan->id,
            $plan->uuid,
            [
                'code' => $plan->code,
                'status' => $plan->status->value,
            ],
        );

        return $plan->fresh();
    }
}
