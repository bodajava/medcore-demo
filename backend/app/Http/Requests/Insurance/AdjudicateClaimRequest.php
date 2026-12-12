<?php

declare(strict_types=1);

namespace App\Http\Requests\Insurance;

use Illuminate\Foundation\Http\FormRequest;

class AdjudicateClaimRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'decision' => ['nullable', 'in:accepted,partially_accepted,denied,resubmission_required'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.line_uuid' => ['required', 'uuid'],
            'lines.*.approved_amount' => ['required', 'numeric', 'min:0'],
            'lines.*.denied_amount' => ['required', 'numeric', 'min:0'],
            'lines.*.denial_code' => ['nullable', 'string', 'max:50'],
            'lines.*.denial_reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
