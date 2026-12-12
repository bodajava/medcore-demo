<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdmissionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'admission_number' => $this->admission_number,
            'patient_id' => $this->patient_id,
            'patient_name' => $this->whenLoaded('patient', fn () => $this->patient->name),
            'patient_name_ar' => $this->whenLoaded('patient', fn () => $this->patient->name_ar),
            'patient_mrn' => $this->whenLoaded('patient', fn () => $this->patient->medical_record_number),
            'attending_doctor_id' => $this->attending_doctor_id,
            'doctor_name' => $this->whenLoaded('attendingDoctor', fn () => $this->attendingDoctor->name),
            'source' => $this->source,
            'admission_type' => $this->admission_type,
            'priority' => $this->priority,
            'status' => $this->status,
            'admitted_at' => $this->admitted_at?->toIso8601String(),
            'expected_discharge_at' => $this->expected_discharge_at?->toIso8601String(),
            'discharged_at' => $this->discharged_at?->toIso8601String(),
            'reason' => $this->reason,
            'diagnosis' => $this->diagnosis,
            'notes' => $this->notes,
            'active_bed_assignment' => new BedAssignmentResource($this->whenLoaded('activeBedAssignment')),
            'vitals' => NursingVitalResource::collection($this->whenLoaded('vitals')),
            'nursing_notes' => NursingNoteResource::collection($this->whenLoaded('nursingNotes')),
            'care_plans' => CarePlanResource::collection($this->whenLoaded('carePlans')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
