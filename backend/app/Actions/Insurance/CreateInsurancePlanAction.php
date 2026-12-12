<?php

declare(strict_types=1);

namespace App\Actions\Insurance;

use App\Exceptions\Insurance\CrossTenantInsuranceReferenceException;
use App\Models\Company;
use App\Models\InsurancePayer;
use App\Models\InsurancePlan;
use App\Models\User;
use App\Services\Audit\AuditService;
use Illuminate\Support\Str;

class CreateInsurancePlanAction
{
    public function __construct(private readonly AuditService $audit) {}

    public function execute(Company $company, array $data, User $user): InsurancePlan
    {
        $payer = InsurancePayer::query()
            ->where('uuid', $data['payer_uuid'])
            ->where('company_id', $company->id)
            ->first();

        if ($payer === null) {
            throw new CrossTenantInsuranceReferenceException('Insurance payer must belong to the active company.');
        }

        $plan = InsurancePlan::query()->create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $company->id,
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
            'plan.created',
            'insurance_plan',
            $plan->id,
            $plan->uuid,
            [
                'code' => $plan->code,
                'payer_code' => $payer->code,
                'plan_type' => $plan->plan_type->value,
                'status' => $plan->status->value,
            ],
        );

        return $plan->fresh();
    }
}
