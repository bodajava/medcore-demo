<?php

declare(strict_types=1);

namespace App\Http\Resources\Insurance;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EligibilityCheckResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'policy_uuid' => $this->policy?->uuid,
            'encounter_uuid' => $this->encounter?->uuid,
            'checked_at' => $this->checked_at?->toIso8601String(),
            'status' => $this->status?->value,
            'coverage_percentage' => $this->coverage_percentage,
            'remaining_limit' => $this->remaining_limit,
            'deductible_remaining' => $this->deductible_remaining,
            'response_code' => $this->response_code,
            'response_summary' => $this->response_summary,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'is_expired' => $this->isExpired(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
