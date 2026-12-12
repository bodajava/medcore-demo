<?php

declare(strict_types=1);

namespace App\Http\Requests\Procurement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InspectGoodsReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.uuid' => ['required', 'string', 'uuid'],
            'lines.*.decision' => ['required', Rule::in(['accept', 'reject'])],
            'lines.*.notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
