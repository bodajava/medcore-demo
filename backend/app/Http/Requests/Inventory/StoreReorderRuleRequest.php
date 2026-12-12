<?php

declare(strict_types=1);

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class StoreReorderRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'item_uuid' => ['required', 'string', 'uuid'],
            'warehouse_uuid' => ['required', 'string', 'uuid'],
            'minimum_quantity' => ['nullable', 'numeric', 'min:0'],
            'reorder_point' => ['required', 'numeric', 'min:0'],
            'reorder_quantity' => ['required', 'numeric', 'gt:0'],
            'maximum_quantity' => ['nullable', 'numeric', 'min:0'],
            'preferred_supplier_uuid' => ['nullable', 'string', 'uuid'],
            'lead_time_days' => ['nullable', 'integer', 'min:0'],
            'enabled' => ['nullable', 'boolean'],
        ];
    }
}
