<?php

declare(strict_types=1);

namespace App\Http\Requests\Doctor;

use Illuminate\Foundation\Http\FormRequest;

class StoreDoctorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'employee_number' => ['nullable', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'name_ar' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'specialty' => ['required', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'license_number' => ['nullable', 'string', 'max:100'],
            'license_expiry_date' => ['nullable', 'date'],
            'education' => ['nullable', 'string'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:100'],
            'consultation_fee' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', 'string', 'in:available,busy,off-duty,on-leave'],
            'rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'avatar' => ['nullable', 'string', 'max:500'],
            'schedule' => ['nullable', 'array'],
            'branches' => ['nullable', 'array'],
            'branches.*' => ['uuid', 'exists:branches,uuid'],
        ];
    }
}
