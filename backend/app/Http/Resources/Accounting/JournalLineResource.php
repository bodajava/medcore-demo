<?php

declare(strict_types=1);

namespace App\Http\Resources\Accounting;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JournalLineResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'account_uuid' => $this->account?->uuid,
            'account_code' => $this->account?->code,
            'account_name' => $this->account?->name,
            'description' => $this->description,
            'debit' => $this->debit,
            'credit' => $this->credit,
            'patient_uuid' => $this->patient?->uuid,
        ];
    }
}
