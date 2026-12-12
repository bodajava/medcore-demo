<?php

declare(strict_types=1);

namespace App\Http\Resources\Laboratory;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LabOrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lab_test_uuid' => $this->labTest?->uuid,
            'lab_test_code' => $this->labTest?->code,
            'lab_test_name' => $this->labTest?->name,
            'status' => $this->status?->value,
            'specimen_identifier' => $this->specimen_identifier,
            'collected_at' => $this->collected_at?->toIso8601String(),
            'resulted_at' => $this->resulted_at?->toIso8601String(),
            'verified_at' => $this->verified_at?->toIso8601String(),
            'results' => LabResultResource::collection($this->whenLoaded('results')),
        ];
    }
}
