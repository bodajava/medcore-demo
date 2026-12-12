<?php

declare(strict_types=1);

namespace App\Http\Resources\Insurance;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PayerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'code' => $this->code,
            'name' => $this->name,
            'name_ar' => $this->name_ar,
            'payer_type' => $this->payer_type?->value,
            'contact_email' => $this->contact_email,
            'contact_phone' => $this->contact_phone,
            'claims_email' => $this->claims_email,
            'electronic_payer_code' => $this->electronic_payer_code,
            'status' => $this->status?->value,
            'payment_terms_days' => $this->payment_terms_days,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
