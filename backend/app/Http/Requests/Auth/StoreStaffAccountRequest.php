<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreStaffAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'name_ar' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')->whereNull('deleted_at')],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', Password::min(10)->letters()->numbers()],
            'role' => ['required', Rule::in(['doctor', 'staff', 'nurse', 'receptionist'])],
            'specialty' => ['required_if:role,doctor', 'nullable', 'string', 'max:150'],
            'license_number' => ['required_if:role,doctor', 'nullable', 'string', 'max:100'],
        ];
    }
}
