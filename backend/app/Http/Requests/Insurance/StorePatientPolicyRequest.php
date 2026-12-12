<?php

declare(strict_types=1);

namespace App\Http\Requests\Insurance;

use Illuminate\Foundation\Http\FormRequest;

class StorePatientPolicyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'plan_uuid' => ['required', 'uuid'],
            'member_number' => ['required', 'string', 'max:100'],
            'policy_number' => ['required', 'string', 'max:100'],
            'group_number' => ['nullable', 'string', 'max:100'],
            'holder_name' => ['required', 'string', 'max:150'],
            'holder_relationship' => ['required', 'in:self,spouse,parent,child,other'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'is_primary' => ['sometimes', 'boolean'],
        ];
    }
}
