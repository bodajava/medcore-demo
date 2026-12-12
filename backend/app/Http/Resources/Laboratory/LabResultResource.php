<?php

declare(strict_types=1);

namespace App\Http\Resources\Laboratory;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LabResultResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'parameter' => $this->parameter,
            'value' => $this->value,
            'numeric_value' => $this->numeric_value,
            'unit' => $this->unit,
            'reference_low' => $this->reference_low,
            'reference_high' => $this->reference_high,
            'flag' => $this->flag?->value,
            'notes' => $this->notes,
            'is_amended' => $this->is_amended,
            'supersedes_result_id' => $this->supersedes_result_id,
            'verified' => $this->verified_at !== null,
            'verified_at' => $this->verified_at?->toIso8601String(),
            'entered_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
