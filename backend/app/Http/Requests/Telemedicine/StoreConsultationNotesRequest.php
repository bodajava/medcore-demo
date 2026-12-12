<?php

declare(strict_types=1);

namespace App\Http\Requests\Telemedicine;

use Illuminate\Foundation\Http\FormRequest;

class StoreConsultationNotesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'chief_complaint' => ['nullable', 'string', 'max:2000'],
            'history_of_present_illness' => ['nullable', 'string', 'max:8000'],
            'examination_summary' => ['nullable', 'string', 'max:8000'],
            'assessment' => ['nullable', 'string', 'max:8000'],
            'plan' => ['nullable', 'string', 'max:8000'],
        ];
    }
}
