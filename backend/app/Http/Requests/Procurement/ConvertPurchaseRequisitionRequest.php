<?php

declare(strict_types=1);

namespace App\Http\Requests\Procurement;

use Illuminate\Foundation\Http\FormRequest;

class ConvertPurchaseRequisitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'supplier_uuid' => ['required', 'string', 'uuid'],
            'warehouse_uuid' => ['nullable', 'string', 'uuid'],
            'expected_delivery_at' => ['nullable', 'date'],
            'currency' => ['nullable', 'string', 'size:3'],
            'notes' => ['nullable', 'string'],
            'line_uuids' => ['nullable', 'array'],
            'line_uuids.*' => ['required', 'string', 'uuid'],
        ];
    }
}
