<?php

declare(strict_types=1);

namespace App\Http\Requests\Insurance;

use Illuminate\Foundation\Http\FormRequest;

class CreateClaimFromInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'encounter_uuid' => ['nullable', 'uuid'],
            'pre_authorization_uuid' => ['nullable', 'uuid'],
            'claim_type' => ['nullable', 'in:professional,institutional,pharmacy'],
        ];
    }
}
