<?php

declare(strict_types=1);

namespace App\Http\Resources\Pharmacy;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PrescriptionItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'medication_uuid' => $this->medication?->uuid,
            'medication_name' => $this->medication?->generic_name,
            'dose' => $this->dose,
            'route' => $this->route,
            'frequency' => $this->frequency,
            'duration' => $this->duration,
            'quantity' => $this->quantity,
            'instructions' => $this->instructions,
            'substitution_allowed' => $this->substitution_allowed,
            'quantity_dispensed' => $this->dispensed_quantity,
        ];
    }
}
