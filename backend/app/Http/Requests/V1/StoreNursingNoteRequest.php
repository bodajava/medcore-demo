<?php

declare(strict_types=1);

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreNursingNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'note_type' => ['required', 'string', 'max:50'],
            'content' => ['required', 'string'],
            'recorded_at' => ['nullable', 'date'],
        ];
    }
}
