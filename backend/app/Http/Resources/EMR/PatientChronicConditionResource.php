<?php

declare(strict_types=1);

namespace App\Http\Resources\EMR;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PatientChronicConditionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'patient_uuid' => $this->patient?->uuid,
            'code' => $this->code,
            'coding_system' => $this->coding_system,
            'name' => $this->name,
            'diagnosed_on' => $this->diagnosed_on?->toDateString(),
            'status' => $this->status?->value,
            'notes' => $this->notes,
            'recorded_by' => $this->recordedBy?->name,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
