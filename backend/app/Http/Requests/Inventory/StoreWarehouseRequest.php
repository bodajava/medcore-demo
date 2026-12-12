<?php

declare(strict_types=1);

namespace App\Http\Requests\Inventory;

use App\Enums\WarehouseStatus;
use App\Enums\WarehouseType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWarehouseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'name_ar' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::enum(WarehouseType::class)],
            'status' => ['nullable', Rule::enum(WarehouseStatus::class)],
            'branch_uuid' => ['nullable', 'string', 'uuid'],
            'manager_user_id' => ['nullable', 'integer'],
            'allow_negative_stock' => ['nullable', 'boolean'],
        ];
    }
}
