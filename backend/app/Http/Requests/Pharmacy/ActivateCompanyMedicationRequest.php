<?php

declare(strict_types=1);

namespace App\Http\Requests\Pharmacy;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActivateCompanyMedicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'catalog_ids' => ['required', 'array', 'min:1', 'max:500'],
            'catalog_ids.*' => ['required', 'integer', 'distinct'],
            'status' => ['nullable', Rule::in(['active', 'discontinued'])],
            'reorder_level' => ['nullable', 'numeric', 'min:0'],
            'sectors' => ['nullable', 'array'],
            'sectors.*' => ['required', Rule::in(['pharmacy', 'clinic', 'hospital'])],
        ];
    }
}
