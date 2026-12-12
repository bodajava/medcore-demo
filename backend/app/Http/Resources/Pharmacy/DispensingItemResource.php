<?php

declare(strict_types=1);

namespace App\Http\Resources\Pharmacy;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DispensingItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'prescription_item_id' => $this->prescription_item_id,
            'medication_batch_id' => $this->medication_batch_id,
            'quantity_dispensed' => $this->quantity_dispensed,
        ];
    }
}
