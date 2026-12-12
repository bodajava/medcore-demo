<?php

declare(strict_types=1);

namespace App\Http\Requests\Inventory;

use App\Enums\InventoryItemStatus;
use App\Enums\InventoryItemType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInventoryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'item_type' => ['required', Rule::enum(InventoryItemType::class)],
            'sku' => ['required', 'string', 'max:50'],
            'barcode' => ['nullable', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:255'],
            'name_ar' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'base_unit' => ['required', 'string', 'max:50'],
            'purchase_unit' => ['nullable', 'string', 'max:50'],
            'conversion_factor' => ['nullable', 'numeric', 'gt:0'],
            'track_lots' => ['nullable', 'boolean'],
            'track_expiry' => ['nullable', 'boolean'],
            'track_serials' => ['nullable', 'boolean'],
            'status' => ['nullable', Rule::enum(InventoryItemStatus::class)],
            'minimum_stock' => ['nullable', 'numeric', 'min:0'],
            'maximum_stock' => ['nullable', 'numeric', 'min:0'],
            'reorder_point' => ['nullable', 'numeric', 'min:0'],
            'preferred_supplier_uuid' => ['nullable', 'string', 'uuid'],
            'medication_uuid' => ['nullable', 'string', 'uuid'],
        ];
    }
}
