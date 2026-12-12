<?php

declare(strict_types=1);

namespace App\Http\Requests\EMR;

use Illuminate\Foundation\Http\FormRequest;

class SignEncounterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }
}
