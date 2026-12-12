<?php

declare(strict_types=1);

namespace App\Http\Requests\Insurance;

use Illuminate\Foundation\Http\FormRequest;

class ApplyRemittanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.claim_uuid' => ['required', 'uuid'],
            'lines.*.claim_line_uuid' => ['nullable', 'uuid'],
            'lines.*.paid_amount' => ['required', 'numeric', 'min:0'],
            'lines.*.adjustment_amount' => ['nullable', 'numeric', 'min:0'],
            'lines.*.patient_responsibility' => ['nullable', 'numeric', 'min:0'],
            'lines.*.adjustment_code' => ['nullable', 'string', 'max:50'],
            'lines.*.adjustment_reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
