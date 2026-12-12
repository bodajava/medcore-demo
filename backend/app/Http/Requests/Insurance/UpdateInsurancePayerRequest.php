<?php

declare(strict_types=1);

namespace App\Http\Requests\Insurance;

use App\Services\Tenant\TenantService;
use Illuminate\Validation\Rule;

class UpdateInsurancePayerRequest extends StoreInsurancePayerRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'code' => [
                'required', 'string', 'max:50',
                Rule::unique('insurance_payers', 'code')
                    ->where('company_id', app(TenantService::class)->activeCompanyId())
                    ->ignore($this->route('uuid'), 'uuid'),
            ],
        ];
    }
}
