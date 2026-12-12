<?php

declare(strict_types=1);

namespace App\Http\Resources\Insurance;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClaimLineResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'invoice_item_id' => $this->invoice_item_id,
            'service_code' => $this->service_code,
            'description' => $this->description,
            'quantity' => $this->quantity,
            'unit_price' => $this->unit_price,
            'claimed_amount' => $this->claimed_amount,
            'approved_amount' => $this->approved_amount,
            'denied_amount' => $this->denied_amount,
            'patient_responsibility' => $this->patient_responsibility,
            'status' => $this->status?->value,
            'denial_code' => $this->denial_code,
            'denial_reason' => $this->denial_reason,
        ];
    }
}
