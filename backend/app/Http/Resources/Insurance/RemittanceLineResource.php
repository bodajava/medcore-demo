<?php

declare(strict_types=1);

namespace App\Http\Resources\Insurance;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RemittanceLineResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'claim_uuid' => $this->claim?->uuid,
            'claim_number' => $this->claim?->claim_number,
            'claim_line_uuid' => $this->claimLine?->uuid,
            'paid_amount' => $this->paid_amount,
            'adjustment_amount' => $this->adjustment_amount,
            'patient_responsibility' => $this->patient_responsibility,
            'adjustment_code' => $this->adjustment_code,
            'adjustment_reason' => $this->adjustment_reason,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
