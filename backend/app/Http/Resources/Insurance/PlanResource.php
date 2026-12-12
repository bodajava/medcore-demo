<?php

declare(strict_types=1);

namespace App\Http\Resources\Insurance;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'insurance_payer_id' => $this->insurance_payer_id,
            'payer_uuid' => $this->payer?->uuid,
            'payer_name' => $this->payer?->name,
            'code' => $this->code,
            'name' => $this->name,
            'plan_type' => $this->plan_type?->value,
            'coverage_percentage' => $this->coverage_percentage,
            'deductible_amount' => $this->deductible_amount,
            'copay_amount' => $this->copay_amount,
            'annual_limit' => $this->annual_limit,
            'requires_pre_authorization' => $this->requires_pre_authorization,
            'effective_from' => $this->effective_from?->toDateString(),
            'effective_to' => $this->effective_to?->toDateString(),
            'status' => $this->status?->value,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
