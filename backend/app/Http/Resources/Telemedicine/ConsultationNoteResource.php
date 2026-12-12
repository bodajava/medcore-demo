<?php

declare(strict_types=1);

namespace App\Http\Resources\Telemedicine;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Represents the clinical note (SOAP) section attached to a telemedicine
 * consultation. The note is persisted on the linked EMR encounter so it is
 * part of the patient's permanent record.
 */
class ConsultationNoteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $encounter = $this->resource;

        return [
            'encounter_uuid' => $encounter !== null ? $encounter->uuid : null,
            'encounter_number' => $encounter !== null ? $encounter->encounter_number : null,
            'encounter_status' => $encounter !== null ? $encounter->status->value : null,
            'chief_complaint' => $encounter !== null ? $encounter->chief_complaint : null,
            'history_of_present_illness' => $encounter !== null ? $encounter->history_of_present_illness : null,
            'examination_summary' => $encounter !== null ? $encounter->examination_summary : null,
            'assessment' => $encounter !== null ? $encounter->assessment : null,
            'plan' => $encounter !== null ? $encounter->plan : null,
            'updated_at' => $encounter !== null ? $encounter->updated_at?->toIso8601String() : null,
        ];
    }
}
