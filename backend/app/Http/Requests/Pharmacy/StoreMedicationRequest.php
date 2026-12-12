<?php

declare(strict_types=1);

namespace App\Http\Requests\Pharmacy;

use App\Services\Tenant\TenantService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMedicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sku' => [
                'required', 'string', 'max:50',
                Rule::unique('medications', 'sku')
                    ->where('company_id', app(TenantService::class)->activeCompanyId()),
            ],
            'generic_name' => ['required', 'string', 'max:255'],
            'brand_name' => ['nullable', 'string', 'max:255'],
            'name_ar' => ['nullable', 'string', 'max:255'],
            'dosage_form' => ['nullable', 'string', 'max:100'],
            'strength' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:50'],
            'barcode' => ['nullable', 'string', 'max:100'],
            'requires_prescription' => ['nullable', 'boolean'],
            'controlled_substance' => ['nullable', 'boolean'],
            'reorder_level' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
