<?php

declare(strict_types=1);

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreAdmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'attending_doctor_id' => ['nullable', 'integer', 'exists:doctors,id'],
            'bed_id' => ['nullable', 'integer', 'exists:beds,id'],
            'source' => ['nullable', 'string', 'max:50'],
            'admission_type' => ['nullable', 'string', 'max:50'],
            'priority' => ['nullable', 'string', 'max:30'],
            'admitted_at' => ['nullable', 'date'],
            'expected_discharge_at' => ['nullable', 'date', 'after:admitted_at'],
            'reason' => ['required', 'string'],
            'diagnosis' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
