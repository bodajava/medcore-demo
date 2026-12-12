<?php

declare(strict_types=1);

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class UpdateReorderRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'minimum_quantity' => ['nullable', 'numeric', 'min:0'],
            'reorder_point' => ['sometimes', 'required', 'numeric', 'min:0'],
            'reorder_quantity' => ['sometimes', 'required', 'numeric', 'gt:0'],
            'maximum_quantity' => ['nullable', 'numeric', 'min:0'],
            'preferred_supplier_uuid' => ['nullable', 'string', 'uuid'],
            'lead_time_days' => ['nullable', 'integer', 'min:0'],
            'enabled' => ['nullable', 'boolean'],
        ];
    }
}
