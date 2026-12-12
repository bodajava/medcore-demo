<?php

declare(strict_types=1);

namespace App\Http\Requests\EMR;

use App\Enums\EncounterType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AmendEncounterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'doctor_uuid' => ['nullable', 'string', 'uuid'],
            'type' => ['sometimes', Rule::enum(EncounterType::class)],
            'chief_complaint' => ['nullable', 'string', 'max:2000'],
            'history_of_present_illness' => ['nullable', 'string', 'max:8000'],
            'examination_summary' => ['nullable', 'string', 'max:8000'],
            'assessment' => ['nullable', 'string', 'max:8000'],
            'plan' => ['nullable', 'string', 'max:8000'],
            'amendment_reason' => ['required', 'string', 'max:1000'],
        ];
    }
}
