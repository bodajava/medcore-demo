<?php

declare(strict_types=1);

namespace App\Http\Resources\EMR;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EncounterVitalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'temperature' => $this->temperature,
            'pulse' => $this->pulse,
            'respiratory_rate' => $this->respiratory_rate,
            'systolic_bp' => $this->systolic_bp,
            'diastolic_bp' => $this->diastolic_bp,
            'spo2' => $this->spo2,
            'weight' => $this->weight,
            'height' => $this->height,
            'bmi' => $this->bmi,
            'pain_score' => $this->pain_score,
            'recorded_at' => $this->recorded_at?->toIso8601String(),
            'recorded_by' => $this->recordedBy?->name,
            'source' => $this->source?->value,
        ];
    }
}
