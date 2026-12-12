<?php

declare(strict_types=1);

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreCarePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'diagnosis_or_problem' => ['required', 'string'],
            'goal' => ['required', 'string'],
            'interventions' => ['required', 'string'],
            'started_at' => ['nullable', 'date'],
        ];
    }
}
