<?php

declare(strict_types=1);

namespace App\Http\Requests\EMR;

use App\Enums\ProcedureStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEncounterProceduresRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'procedures' => ['required', 'array', 'min:1'],
            'procedures.*.code' => ['nullable', 'string', 'max:32'],
            'procedures.*.coding_system' => ['nullable', 'string', 'max:32'],
            'procedures.*.name' => ['required', 'string', 'max:500'],
            'procedures.*.description' => ['nullable', 'string', 'max:4000'],
            'procedures.*.performed_at' => ['nullable', 'date'],
            'procedures.*.status' => ['nullable', Rule::enum(ProcedureStatus::class)],
        ];
    }
}
