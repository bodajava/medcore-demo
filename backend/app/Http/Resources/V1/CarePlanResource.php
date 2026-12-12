<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CarePlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'admission_id' => $this->admission_id,
            'patient_id' => $this->patient_id,
            'title' => $this->title,
            'diagnosis_or_problem' => $this->diagnosis_or_problem,
            'goal' => $this->goal,
            'interventions' => $this->interventions,
            'status' => $this->status,
            'started_at' => $this->started_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'creator_name' => $this->whenLoaded('creator', fn () => $this->creator->name),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
