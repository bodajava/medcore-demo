<?php

declare(strict_types=1);

namespace App\Http\Requests\Insurance;

use Illuminate\Foundation\Http\FormRequest;

class StorePreAuthorizationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'patient_uuid' => ['required', 'uuid'],
            'patient_insurance_policy_uuid' => ['required', 'uuid'],
            'encounter_uuid' => ['nullable', 'uuid'],
            'service_type' => ['required', 'string', 'max:50'],
            'requested_amount' => ['required', 'numeric', 'min:0.01'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
