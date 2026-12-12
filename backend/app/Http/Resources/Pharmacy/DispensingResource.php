<?php

declare(strict_types=1);

namespace App\Http\Resources\Pharmacy;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DispensingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'dispensing_number' => $this->dispensing_number,
            'prescription_uuid' => $this->prescription?->uuid,
            'status' => $this->status?->value,
            'dispensed_at' => $this->dispensed_at?->toIso8601String(),
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
            'items' => DispensingItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
