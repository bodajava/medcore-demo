<?php

declare(strict_types=1);

namespace App\Http\Requests\Procurement;

use App\Enums\PriorityLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePurchaseRequisitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'warehouse_uuid' => ['required', 'string', 'uuid'],
            'department' => ['nullable', 'string', 'max:255'],
            'needed_by' => ['nullable', 'date'],
            'priority' => ['nullable', Rule::enum(PriorityLevel::class)],
            'notes' => ['nullable', 'string'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.item_uuid' => ['required', 'string', 'uuid'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
            'lines.*.estimated_unit_price' => ['nullable', 'numeric', 'min:0'],
            'lines.*.justification' => ['nullable', 'string'],
        ];
    }
}
