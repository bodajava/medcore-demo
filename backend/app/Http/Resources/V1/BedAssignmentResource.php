<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BedAssignmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'admission_id' => $this->admission_id,
            'bed_id' => $this->bed_id,
            'bed' => new BedResource($this->whenLoaded('bed')),
            'assigned_at' => $this->assigned_at?->toIso8601String(),
            'released_at' => $this->released_at?->toIso8601String(),
            'assignment_type' => $this->assignment_type,
            'reason' => $this->reason,
            'assigned_by' => $this->assigned_by,
        ];
    }
}
