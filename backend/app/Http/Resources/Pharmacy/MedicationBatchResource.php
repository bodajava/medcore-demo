<?php

declare(strict_types=1);

namespace App\Http\Resources\Pharmacy;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MedicationBatchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'branch_uuid' => $this->branch?->uuid,
            'medication_uuid' => $this->medication?->uuid,
            'batch_number' => $this->batch_number,
            'expiry_date' => $this->expiry_date?->toDateString(),
            'quantity_received' => $this->quantity_received,
            'quantity_available' => $this->quantity_available,
            'unit_cost' => $this->unit_cost,
            'supplier' => $this->supplier,
            'received_at' => $this->received_at?->toIso8601String(),
            'expiring_soon' => $this->expiry_date !== null
                && $this->expiry_date->isBefore(now()->addDays(90)),
        ];
    }
}
