<?php

declare(strict_types=1);

namespace App\Http\Requests\EMR;

use App\Enums\DiagnosisType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEncounterDiagnosesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'diagnoses' => ['required', 'array', 'min:1'],
            'diagnoses.*.code' => ['nullable', 'string', 'max:32'],
            'diagnoses.*.coding_system' => ['nullable', 'string', 'max:32'],
            'diagnoses.*.description' => ['required', 'string', 'max:1000'],
            'diagnoses.*.type' => ['nullable', Rule::enum(DiagnosisType::class)],
            'diagnoses.*.is_primary' => ['nullable', 'boolean'],
            'diagnoses.*.diagnosed_at' => ['nullable', 'date'],
        ];
    }
}
