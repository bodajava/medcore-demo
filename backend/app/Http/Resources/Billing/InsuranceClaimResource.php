<?php

declare(strict_types=1);

namespace App\Http\Resources\Billing;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InsuranceClaimResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'claim_number' => $this->claim_number,
            'patient_uuid' => $this->patient?->uuid,
            'invoice_uuid' => $this->invoice?->uuid,
            'invoice_number' => $this->invoice?->invoice_number,
            'provider' => $this->provider,
            'policy_number' => $this->policy_number,
            'status' => $this->status?->value,
            'submitted_amount' => $this->submitted_amount,
            'approved_amount' => $this->approved_amount,
            'rejected_amount' => $this->rejected_amount,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'processed_at' => $this->processed_at?->toIso8601String(),
            'rejection_reason' => $this->rejection_reason,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
