<?php

declare(strict_types=1);

namespace App\Http\Resources\Insurance;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RemittanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'remittance_number' => $this->remittance_number,
            'payer_uuid' => $this->payer?->uuid,
            'payer_name' => $this->payer?->name,
            'received_at' => $this->received_at?->toIso8601String(),
            'total_amount' => $this->total_amount,
            'unapplied_amount' => $this->unapplied_amount,
            'status' => $this->status?->value,
            'reference' => $this->reference,
            'created_at' => $this->created_at?->toIso8601String(),
            'lines' => RemittanceLineResource::collection($this->whenLoaded('lines')),
        ];
    }
}
