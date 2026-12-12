<?php

declare(strict_types=1);

namespace App\Http\Requests\Pharmacy;

use Illuminate\Foundation\Http\FormRequest;

class StoreMedicationImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:204800'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'An import file (CSV or XLSX) is required.',
            'file.max' => 'The import file must not exceed 200 MB.',
        ];
    }
}
