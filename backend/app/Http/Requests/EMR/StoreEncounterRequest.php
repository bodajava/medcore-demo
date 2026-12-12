<?php

declare(strict_types=1);

namespace App\Http\Requests\EMR;

use App\Enums\EncounterType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEncounterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'patient_uuid' => ['required', 'string', 'uuid'],
            'doctor_uuid' => ['nullable', 'string', 'uuid'],
            'appointment_uuid' => ['nullable', 'string', 'uuid'],
            'admission_uuid' => ['nullable', 'string', 'uuid'],
            'type' => ['required', Rule::enum(EncounterType::class)],
            'chief_complaint' => ['nullable', 'string', 'max:2000'],
            'history_of_present_illness' => ['nullable', 'string', 'max:8000'],
            'examination_summary' => ['nullable', 'string', 'max:8000'],
            'assessment' => ['nullable', 'string', 'max:8000'],
            'plan' => ['nullable', 'string', 'max:8000'],
            'started_at' => ['nullable', 'date'],
        ];
    }
}
