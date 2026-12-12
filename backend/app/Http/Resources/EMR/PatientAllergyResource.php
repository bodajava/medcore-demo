<?php

declare(strict_types=1);

namespace App\Http\Resources\EMR;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PatientAllergyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'patient_uuid' => $this->patient?->uuid,
            'substance' => $this->substance,
            'reaction' => $this->reaction,
            'severity' => $this->severity?->value,
            'status' => $this->status?->value,
            'onset_date' => $this->onset_date?->toDateString(),
            'recorded_by' => $this->recordedBy?->name,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
