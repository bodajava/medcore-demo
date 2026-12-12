<?php

declare(strict_types=1);

namespace App\Http\Requests\Inventory;

use App\Enums\StockCountType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StartStockCountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'warehouse_uuid' => ['required', 'string', 'uuid'],
            'type' => ['nullable', Rule::enum(StockCountType::class)],
            'notes' => ['nullable', 'string'],
            'items' => ['nullable', 'array'],
            'items.*.item_uuid' => ['required_with:items', 'string', 'uuid'],
        ];
    }
}
