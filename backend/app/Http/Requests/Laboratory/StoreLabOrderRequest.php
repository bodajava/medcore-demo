<?php

declare(strict_types=1);

namespace App\Http\Requests\Laboratory;

use Illuminate\Foundation\Http\FormRequest;

class StoreLabOrderRequest extends FormRequest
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
            'priority' => ['nullable', 'string', 'in:routine,urgent,stat'],
            'clinical_notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.lab_test_uuid' => ['required', 'string', 'uuid'],
        ];
    }
}
