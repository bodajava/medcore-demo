<?php

declare(strict_types=1);

namespace App\Http\Requests\Insurance;

use App\Services\Tenant\TenantService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInsurancePayerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => [
                'required', 'string', 'max:50',
                Rule::unique('insurance_payers', 'code')
                    ->where('company_id', app(TenantService::class)->activeCompanyId()),
            ],
            'name' => ['required', 'string', 'max:150'],
            'name_ar' => ['nullable', 'string', 'max:150'],
            'payer_type' => ['required', 'in:private,government,corporate,self_funded'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'claims_email' => ['nullable', 'email', 'max:150'],
            'electronic_payer_code' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'in:active,inactive,suspended'],
            'payment_terms_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
        ];
    }
}
