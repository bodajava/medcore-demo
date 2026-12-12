<?php

declare(strict_types=1);

namespace App\Http\Resources\Pharmacy;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PrescriptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'prescription_number' => $this->prescription_number,
            'patient_uuid' => $this->patient?->uuid,
            'patient_name' => $this->patient?->name,
            'doctor_uuid' => $this->doctor?->uuid,
            'status' => $this->status?->value,
            'prescribed_at' => $this->prescribed_at?->toIso8601String(),
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
            'items' => PrescriptionItemResource::collection($this->whenLoaded('items')),
            'dispensings' => DispensingResource::collection($this->whenLoaded('dispensings')),
        ];
    }
}
