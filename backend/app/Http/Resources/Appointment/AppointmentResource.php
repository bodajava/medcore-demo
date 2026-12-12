<?php

declare(strict_types=1);

namespace App\Http\Resources\Appointment;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AppointmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'appointment_number' => $this->appointment_number,
            'appointment_date' => $this->appointment_date?->toDateString(),
            'start_at' => $this->start_at,
            'end_at' => $this->end_at,
            'status' => $this->status?->value,
            'type' => $this->type?->value,
            'reason' => $this->reason,
            'notes' => $this->notes,
            'cancellation_reason' => $this->cancellation_reason,
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'checked_in_at' => $this->checked_in_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'patient' => $this->whenLoaded('patient', fn () => ['uuid' => $this->patient->uuid, 'name' => $this->patient->name, 'phone' => $this->patient->phone]),
            'doctor' => $this->whenLoaded('doctor', fn () => ['uuid' => $this->doctor->uuid, 'name' => $this->doctor->name, 'specialty' => $this->doctor->specialty]),
            'branch' => $this->whenLoaded('branch', fn () => ['uuid' => $this->branch->uuid, 'name' => $this->branch->name]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
