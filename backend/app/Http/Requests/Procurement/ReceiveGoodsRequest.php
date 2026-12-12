<?php

declare(strict_types=1);

namespace App\Http\Requests\Procurement;

use Illuminate\Foundation\Http\FormRequest;

class ReceiveGoodsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'purchase_order_uuid' => ['required', 'string', 'uuid'],
            'warehouse_uuid' => ['required', 'string', 'uuid'],
            'received_at' => ['nullable', 'date'],
            'supplier_delivery_note' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.po_line_uuid' => ['required', 'string', 'uuid'],
            'lines.*.received_quantity' => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_cost' => ['nullable', 'numeric', 'min:0'],
            'lines.*.expires_at' => ['nullable', 'date'],
            'lines.*.manufactured_at' => ['nullable', 'date'],
            'lines.*.lot_number' => ['nullable', 'string', 'max:100'],
            'lines.*.batch_number' => ['nullable', 'string', 'max:100'],
            'lines.*.serial_number' => ['nullable', 'string', 'max:100'],
        ];
    }
}
