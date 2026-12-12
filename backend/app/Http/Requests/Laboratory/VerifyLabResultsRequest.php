<?php

declare(strict_types=1);

namespace App\Http\Requests\Laboratory;

use Illuminate\Foundation\Http\FormRequest;

class VerifyLabResultsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'result_ids' => ['required', 'array', 'min:1'],
            'result_ids.*' => ['required', 'integer'],
        ];
    }
}
