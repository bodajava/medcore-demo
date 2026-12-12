<?php

declare(strict_types=1);

namespace App\Http\Requests\EMR;

use App\Enums\ChronicConditionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePatientChronicConditionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['nullable', 'string', 'max:32'],
            'coding_system' => ['nullable', 'string', 'max:32'],
            'name' => ['required', 'string', 'max:500'],
            'diagnosed_on' => ['nullable', 'date'],
            'status' => ['nullable', Rule::enum(ChronicConditionStatus::class)],
            'notes' => ['nullable', 'string', 'max:4000'],
        ];
    }
}
