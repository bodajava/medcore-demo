<?php

declare(strict_types=1);

namespace App\Http\Requests\EMR;

use App\Enums\EncounterVitalsSource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEncounterVitalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'temperature' => ['nullable', 'numeric', 'between:32.0,45.0'],
            'pulse' => ['nullable', 'integer', 'between:20,250'],
            'respiratory_rate' => ['nullable', 'integer', 'between:4,80'],
            'systolic_bp' => ['nullable', 'integer', 'between:40,300'],
            'diastolic_bp' => ['nullable', 'integer', 'between:20,200'],
            'spo2' => ['nullable', 'integer', 'between:50,100'],
            'weight' => ['nullable', 'numeric', 'between:0.5,400'],
            'height' => ['nullable', 'numeric', 'between:20,250'],
            'pain_score' => ['nullable', 'integer', 'between:0,10'],
            'recorded_at' => ['nullable', 'date'],
            'source' => ['nullable', Rule::enum(EncounterVitalsSource::class)],
        ];
    }
}
