<?php

declare(strict_types=1);

namespace App\Http\Resources\Insurance;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PreAuthorizationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'pre_authorization_number' => $this->pre_authorization_number,
            'masked_authorization_number' => $this->masked_authorization_number,
            'patient_uuid' => $this->patient?->uuid,
            'patient_name' => $this->patient?->name,
            'policy_uuid' => $this->policy?->uuid,
            'encounter_uuid' => $this->encounter?->uuid,
            'service_type' => $this->service_type,
            'requested_amount' => $this->requested_amount,
            'approved_amount' => $this->approved_amount,
            'requested_at' => $this->requested_at?->toIso8601String(),
            'responded_at' => $this->responded_at?->toIso8601String(),
            'valid_from' => $this->valid_from?->toDateString(),
            'valid_to' => $this->valid_to?->toDateString(),
            'status' => $this->status?->value,
            'denial_code' => $this->denial_code,
            'denial_reason' => $this->denial_reason,
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
