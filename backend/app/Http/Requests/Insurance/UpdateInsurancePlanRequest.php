<?php

declare(strict_types=1);

namespace App\Http\Requests\Insurance;

use App\Models\InsurancePayer;
use App\Models\InsurancePlan;
use App\Services\Tenant\TenantService;
use Illuminate\Validation\Rule;

class UpdateInsurancePlanRequest extends StoreInsurancePlanRequest
{
    public function rules(): array
    {
        $companyId = app(TenantService::class)->activeCompanyId();
        $payerId = $this->input('payer_uuid')
            ? InsurancePayer::query()->where('uuid', $this->input('payer_uuid'))->where('company_id', $companyId)->value('id')
            : InsurancePlan::query()->where('uuid', $this->route('uuid'))->value('insurance_payer_id');

        return [
            ...parent::rules(),
            'payer_uuid' => ['sometimes', 'required', 'uuid'],
            'code' => [
                'required', 'string', 'max:50',
                Rule::unique('insurance_plans', 'code')
                    ->where('company_id', $companyId)
                    ->where('insurance_payer_id', $payerId)
                    ->ignore($this->route('uuid'), 'uuid'),
            ],
        ];
    }
}
