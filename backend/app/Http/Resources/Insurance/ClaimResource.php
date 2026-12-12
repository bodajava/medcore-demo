<?php

declare(strict_types=1);

namespace App\Http\Resources\Insurance;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClaimResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'claim_number' => $this->claim_number,
            'external_claim_number' => $this->external_claim_number,
            'claim_type' => $this->claim_type?->value,
            'patient_uuid' => $this->patient?->uuid,
            'patient_name' => $this->patient?->name,
            'invoice_uuid' => $this->invoice?->uuid,
            'invoice_number' => $this->invoice?->invoice_number,
            'payer_uuid' => $this->payer?->uuid,
            'payer_name' => $this->payer?->name,
            'plan_uuid' => $this->plan?->uuid,
            'plan_name' => $this->plan?->name,
            'policy_uuid' => $this->policy?->uuid,
            'encounter_uuid' => $this->encounter?->uuid,
            'pre_authorization_uuid' => $this->preAuthorization?->uuid,
            'status' => $this->status?->value,
            'total_claimed' => $this->total_claimed ?? $this->submitted_amount,
            'total_approved' => $this->total_approved,
            'total_denied' => $this->total_denied,
            'total_paid' => $this->total_paid,
            'patient_responsibility' => $this->patient_responsibility,
            'version' => $this->version,
            'parent_claim_uuid' => $this->parentClaim?->uuid,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'adjudicated_at' => $this->adjudicated_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'lines' => ClaimLineResource::collection($this->whenLoaded('lines')),
            'submissions' => ClaimSubmissionResource::collection($this->whenLoaded('submissions')),
        ];
    }
}
