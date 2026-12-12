<?php

declare(strict_types=1);

namespace App\Http\Requests\Laboratory;

use Illuminate\Foundation\Http\FormRequest;

class SubmitLabResultsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'results' => ['required', 'array', 'min:1'],
            'results.*.lab_order_item_id' => ['required', 'integer'],
            'results.*.parameter' => ['required', 'string', 'max:255'],
            'results.*.value' => ['required', 'string', 'max:255'],
            'results.*.numeric_value' => ['nullable', 'numeric'],
            'results.*.unit' => ['nullable', 'string', 'max:50'],
            'results.*.reference_low' => ['nullable', 'numeric'],
            'results.*.reference_high' => ['nullable', 'numeric'],
            'results.*.flag' => ['nullable', 'string', 'in:normal,high,low,critical'],
            'results.*.notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
