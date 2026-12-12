<?php

declare(strict_types=1);

namespace App\Http\Requests\EMR;

use App\Enums\EncounterStatus;
use App\Enums\EncounterType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEncounterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['sometimes', Rule::enum(EncounterType::class)],
            'status' => ['sometimes', Rule::in([EncounterStatus::Draft->value, EncounterStatus::InProgress->value])],
            'chief_complaint' => ['nullable', 'string', 'max:2000'],
            'history_of_present_illness' => ['nullable', 'string', 'max:8000'],
            'examination_summary' => ['nullable', 'string', 'max:8000'],
            'assessment' => ['nullable', 'string', 'max:8000'],
            'plan' => ['nullable', 'string', 'max:8000'],
            'started_at' => ['nullable', 'date'],
            'ended_at' => ['nullable', 'date'],
        ];
    }
}
