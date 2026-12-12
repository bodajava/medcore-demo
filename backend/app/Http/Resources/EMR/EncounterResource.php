<?php

declare(strict_types=1);

namespace App\Http\Resources\EMR;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EncounterResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'encounter_number' => $this->encounter_number,
            'patient_uuid' => $this->patient?->uuid,
            'patient_name' => $this->patient?->name,
            'doctor_uuid' => $this->doctor?->uuid,
            'doctor_name' => $this->doctor?->name,
            'appointment_uuid' => $this->appointment?->uuid,
            'admission_uuid' => $this->admission?->uuid,
            'amended_from_uuid' => $this->amendedFrom?->uuid,
            'type' => $this->type->value,
            'status' => $this->status->value,
            'chief_complaint' => $this->chief_complaint,
            'history_of_present_illness' => $this->history_of_present_illness,
            'examination_summary' => $this->examination_summary,
            'assessment' => $this->assessment,
            'plan' => $this->plan,
            'started_at' => $this->started_at?->toIso8601String(),
            'ended_at' => $this->ended_at?->toIso8601String(),
            'signed_at' => $this->signed_at?->toIso8601String(),
            'signed_by' => $this->signedBy?->name,
            'version' => $this->version,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'vitals' => EncounterVitalResource::collection($this->whenLoaded('vitals')),
            'diagnoses' => EncounterDiagnosisResource::collection($this->whenLoaded('diagnoses')),
            'procedures' => EncounterProcedureResource::collection($this->whenLoaded('procedures')),
        ];
    }
}
