<?php

declare(strict_types=1);

namespace App\Http\Resources\Telemedicine;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConsultationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'status' => $this->status?->value,
            'started_at' => $this->started_at?->toIso8601String(),
            'ended_at' => $this->ended_at?->toIso8601String(),
            'appointment' => $this->whenLoaded('appointment', fn () => [
                'uuid' => $this->appointment->uuid,
                'number' => $this->appointment->appointment_number,
                'date' => $this->appointment->appointment_date?->toDateString(),
                'start_at' => $this->appointment->start_at,
                'reason' => $this->appointment->reason,
            ]),
            'doctor' => $this->whenLoaded('doctor', fn () => [
                'uuid' => $this->doctor->uuid,
                'name' => $this->doctor->name,
                'name_ar' => $this->doctor->name_ar,
                'specialty' => $this->doctor->specialty,
            ]),
            'patient' => $this->whenLoaded('patient', fn () => [
                'uuid' => $this->patient->uuid,
                'name' => $this->patient->name,
                'name_ar' => $this->patient->name_ar,
                'blood_type' => $this->patient->blood_type,
                'date_of_birth' => $this->patient->date_of_birth?->toDateString(),
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
