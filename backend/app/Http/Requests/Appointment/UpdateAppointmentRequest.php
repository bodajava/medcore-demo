<?php

declare(strict_types=1);

namespace App\Http\Requests\Appointment;

use App\Services\Tenant\TenantService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $companyId = app(TenantService::class)->activeCompanyId();

        return [
            'patient_uuid' => [
                'sometimes', 'required', 'uuid',
                Rule::exists('patients', 'uuid')->where('company_id', $companyId),
            ],
            'doctor_uuid' => [
                'sometimes', 'required', 'uuid',
                Rule::exists('doctors', 'uuid')->where('company_id', $companyId),
            ],
            'branch_uuid' => [
                'sometimes', 'required', 'uuid',
                Rule::exists('branches', 'uuid')->where('company_id', $companyId),
            ],
            'appointment_date' => ['sometimes', 'required', 'date'],
            'start_at' => ['sometimes', 'required', 'date_format:H:i'],
            'end_at' => ['sometimes', 'required', 'date_format:H:i', 'after:start_at'],
            'type' => ['nullable', 'string', 'in:consultation,follow-up,emergency,telemedicine,lab,imaging'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
