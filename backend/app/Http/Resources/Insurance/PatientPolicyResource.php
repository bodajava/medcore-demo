<?php

declare(strict_types=1);

namespace App\Http\Resources\Insurance;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Policy resource. Sensitive identifiers are NEVER exposed in full:
 * only masked representations are returned.
 */
class PatientPolicyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'patient_uuid' => $this->patient?->uuid,
            'patient_name' => $this->patient?->name,
            'plan_uuid' => $this->plan?->uuid,
            'plan_name' => $this->plan?->name,
            'plan_code' => $this->plan?->code,
            'payer_uuid' => $this->plan?->payer?->uuid,
            'payer_name' => $this->plan?->payer?->name,
            'masked_member_number' => $this->masked_member_number,
            'masked_policy_number' => $this->masked_policy_number,
            'masked_group_number' => $this->masked_group_number,
            'holder_name' => $this->holder_name,
            'holder_relationship' => $this->holder_relationship?->value,
            'effective_from' => $this->effective_from?->toDateString(),
            'effective_to' => $this->effective_to?->toDateString(),
            'is_primary' => $this->is_primary,
            'status' => $this->status?->value,
            'verified_at' => $this->verified_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
