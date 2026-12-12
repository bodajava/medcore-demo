<?php

declare(strict_types=1);

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreVitalsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'recorded_at' => ['nullable', 'date'],
            'temperature' => ['nullable', 'numeric', 'between:30,45'],
            'pulse' => ['nullable', 'integer', 'between:20,250'],
            'respiratory_rate' => ['nullable', 'integer', 'between:5,60'],
            'systolic_bp' => ['nullable', 'integer', 'between:40,250'],
            'diastolic_bp' => ['nullable', 'integer', 'between:20,150'],
            'oxygen_saturation' => ['nullable', 'integer', 'between:50,100'],
            'blood_glucose' => ['nullable', 'numeric', 'between:20,800'],
            'weight' => ['nullable', 'numeric', 'between:1,500'],
            'height' => ['nullable', 'numeric', 'between:30,250'],
            'pain_score' => ['nullable', 'integer', 'between:0,10'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
