<?php

declare(strict_types=1);

namespace App\Http\Requests\Procurement;

use Illuminate\Foundation\Http\FormRequest;

class StorePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'requisition_uuid' => ['required', 'string', 'uuid'],
            'supplier_uuid' => ['required', 'string', 'uuid'],
            'warehouse_uuid' => ['required', 'string', 'uuid'],
            'currency' => ['nullable', 'string', 'size:3'],
            'payment_terms_days' => ['nullable', 'integer', 'min:0'],
            'expected_delivery_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
