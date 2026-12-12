<?php

declare(strict_types=1);

namespace App\Http\Requests\Insurance;

use Illuminate\Foundation\Http\FormRequest;

class RunEligibilityCheckRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'encounter_uuid' => ['nullable', 'uuid'],
            'service_type' => ['nullable', 'string', 'max:50'],
        ];
    }
}
