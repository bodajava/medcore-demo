<?php

declare(strict_types=1);

namespace App\Http\Requests\EMR;

use App\Enums\AllergySeverity;
use App\Enums\AllergyStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePatientAllergyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reaction' => ['nullable', 'string', 'max:1000'],
            'severity' => ['nullable', Rule::enum(AllergySeverity::class)],
            'status' => ['nullable', Rule::enum(AllergyStatus::class)],
            'onset_date' => ['nullable', 'date'],
        ];
    }
}
