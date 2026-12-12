<?php

declare(strict_types=1);

namespace App\Http\Requests\Procurement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApprovePurchaseRequisitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in(['approved', 'rejected', 'reduced'])],
            'reason' => ['nullable', 'string', 'max:1000'],
            'lines' => ['nullable', 'array'],
            'lines.*.uuid' => ['required_with:lines', 'string', 'uuid'],
            'lines.*.decision' => ['required_with:lines', Rule::in(['approved', 'rejected', 'reduced'])],
            'lines.*.approved_quantity' => ['nullable', 'numeric', 'gt:0'],
            'lines.*.reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
