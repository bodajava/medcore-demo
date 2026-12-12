<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class SetContextRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'company_uuid' => ['required', 'string', 'uuid', 'exists:companies,uuid'],
            'branch_uuid' => ['sometimes', 'nullable', 'string', 'uuid', 'exists:branches,uuid'],
        ];
    }
}
