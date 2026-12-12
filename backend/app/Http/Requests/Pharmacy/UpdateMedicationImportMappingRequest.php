<?php

declare(strict_types=1);

namespace App\Http\Requests\Pharmacy;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMedicationImportMappingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mapping' => ['required', 'array', 'min:1'],
            'mapping.*' => ['required', 'string', 'max:100'],

            'mode' => ['required', Rule::in(['insert', 'update', 'upsert'])],
            'duplicate_policy' => ['required', Rule::in(['skip', 'update', 'reject'])],
            'sectors' => ['nullable', 'array'],
            'sectors.*' => ['required', Rule::in(['pharmacy', 'clinic', 'hospital'])],
            'defaults' => ['nullable', 'array'],
            'row_start' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
