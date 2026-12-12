<?php

declare(strict_types=1);

namespace App\Http\Requests\Laboratory;

use Illuminate\Foundation\Http\FormRequest;

class CollectLabOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'specimens' => ['required', 'array', 'min:1'],
            'specimens.*.lab_order_item_id' => ['required', 'integer'],
            'specimens.*.specimen_identifier' => ['nullable', 'string', 'max:100'],
        ];
    }
}
