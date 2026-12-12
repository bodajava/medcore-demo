<?php

declare(strict_types=1);

namespace App\Http\Requests\Pharmacy;

use Illuminate\Foundation\Http\FormRequest;

class StorePrescriptionRequest extends FormRequest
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
            'prescribed_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.medication_uuid' => ['required', 'string', 'uuid'],
            'items.*.dose' => ['nullable', 'string', 'max:100'],
            'items.*.route' => ['nullable', 'string', 'max:50'],
            'items.*.frequency' => ['nullable', 'string', 'max:100'],
            'items.*.duration' => ['nullable', 'string', 'max:100'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.instructions' => ['nullable', 'string', 'max:2000'],
            'items.*.substitution_allowed' => ['nullable', 'boolean'],
        ];
    }
}
