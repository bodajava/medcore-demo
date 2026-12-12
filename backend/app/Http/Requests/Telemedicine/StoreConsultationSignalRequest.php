<?php

declare(strict_types=1);

namespace App\Http\Requests\Telemedicine;

use Illuminate\Foundation\Http\FormRequest;

class StoreConsultationSignalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'string', 'in:offer,answer,candidate,end'],
            'payload' => ['required', 'array'],
        ];
    }
}
