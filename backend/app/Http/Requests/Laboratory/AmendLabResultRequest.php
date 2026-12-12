<?php

declare(strict_types=1);

namespace App\Http\Requests\Laboratory;

use Illuminate\Foundation\Http\FormRequest;

class AmendLabResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'value' => ['required', 'string', 'max:255'],
            'numeric_value' => ['nullable', 'numeric'],
            'unit' => ['nullable', 'string', 'max:50'],
            'reference_low' => ['nullable', 'numeric'],
            'reference_high' => ['nullable', 'numeric'],
            'flag' => ['nullable', 'string', 'in:normal,high,low,critical'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
