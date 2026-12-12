<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BedResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'code' => $this->code,
            'label' => $this->label,
            'bed_type' => $this->bed_type,
            'status' => $this->status,
            'room_id' => $this->room_id,
            'ward_id' => $this->ward_id,
            'room_name' => $this->whenLoaded('room', fn () => $this->room->name),
            'ward_name' => $this->whenLoaded('ward', fn () => $this->ward->name),
            'current_admission' => new AdmissionResource($this->whenLoaded('currentAdmission')),
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
