<?php

declare(strict_types=1);

namespace App\Http\Resources\Pharmacy;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockMovementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'medication_uuid' => $this->medication?->uuid,
            'medication_name' => $this->medication?->generic_name,
            'medication_batch_id' => $this->medication_batch_id,
            'type' => $this->type?->value,
            'quantity' => $this->quantity,
            'reference_type' => $this->reference_type,
            'reference_id' => $this->reference_id,
            'reason' => $this->reason,
            'occurred_at' => $this->occurred_at?->toIso8601String(),
        ];
    }
}
