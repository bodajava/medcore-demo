<?php

declare(strict_types=1);

namespace App\Http\Resources\Laboratory;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LabOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'order_number' => $this->order_number,
            'patient_uuid' => $this->patient?->uuid,
            'patient_name' => $this->patient?->name,
            'doctor_uuid' => $this->doctor?->uuid,
            'priority' => $this->priority?->value,
            'status' => $this->status?->value,
            'clinical_notes' => $this->clinical_notes,
            'ordered_at' => $this->ordered_at?->toIso8601String(),
            'collected_at' => $this->collected_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'items' => LabOrderItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
