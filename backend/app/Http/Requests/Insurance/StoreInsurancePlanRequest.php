<?php

declare(strict_types=1);

namespace App\Http\Requests\Insurance;

use App\Models\InsurancePayer;
use App\Services\Tenant\TenantService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInsurancePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $companyId = app(TenantService::class)->activeCompanyId();
        $payerId = $this->input('payer_uuid')
            ? InsurancePayer::query()->where('uuid', $this->input('payer_uuid'))->where('company_id', $companyId)->value('id')
            : null;

        return [
            'payer_uuid' => ['required', 'uuid'],
            'code' => [
                'required', 'string', 'max:50',
                Rule::unique('insurance_plans', 'code')
                    ->where('company_id', $companyId)
                    ->where('insurance_payer_id', $payerId),
            ],
            'name' => ['required', 'string', 'max:150'],
            'plan_type' => ['required', 'in:hmo,ppo,epo,pos,government,corporate'],
            'coverage_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'deductible_amount' => ['required', 'numeric', 'min:0'],
            'copay_amount' => ['required', 'numeric', 'min:0'],
            'annual_limit' => ['nullable', 'numeric', 'min:0'],
            'requires_pre_authorization' => ['sometimes', 'boolean'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'status' => ['required', 'in:active,inactive,expired'],
        ];
    }
}
