<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NursingVitalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'admission_id' => $this->admission_id,
            'patient_id' => $this->patient_id,
            'recorded_by' => $this->recorded_by,
            'recorder_name' => $this->whenLoaded('recorder', fn () => $this->recorder->name),
            'recorded_at' => $this->recorded_at?->toIso8601String(),
            'temperature' => $this->temperature !== null ? (float) $this->temperature : null,
            'pulse' => $this->pulse,
            'respiratory_rate' => $this->respiratory_rate,
            'systolic_bp' => $this->systolic_bp,
            'diastolic_bp' => $this->diastolic_bp,
            'oxygen_saturation' => $this->oxygen_saturation,
            'blood_glucose' => $this->blood_glucose !== null ? (float) $this->blood_glucose : null,
            'weight' => $this->weight !== null ? (float) $this->weight : null,
            'height' => $this->height !== null ? (float) $this->height : null,
            'pain_score' => $this->pain_score,
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
