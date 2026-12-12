<?php

declare(strict_types=1);

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class UpdateWarehouseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'name_ar' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:20'],
            'branch_uuid' => ['nullable', 'string', 'uuid'],
            'manager_user_id' => ['nullable', 'integer'],
            'allow_negative_stock' => ['nullable', 'boolean'],
        ];
    }
}
