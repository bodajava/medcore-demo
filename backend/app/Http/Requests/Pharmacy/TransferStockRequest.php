<?php

declare(strict_types=1);

namespace App\Http\Requests\Pharmacy;

use Illuminate\Foundation\Http\FormRequest;

class TransferStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'to_branch_uuid' => ['required', 'string', 'uuid'],
            'quantity' => ['required', 'numeric', 'gt:0'],
        ];
    }
}
