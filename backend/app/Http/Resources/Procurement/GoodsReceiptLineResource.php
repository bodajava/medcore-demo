<?php

declare(strict_types=1);

namespace App\Http\Resources\Procurement;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GoodsReceiptLineResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'item' => $this->whenLoaded('inventoryItem', fn () => [
                'uuid' => $this->inventoryItem->uuid,
                'name' => $this->inventoryItem->name,
                'sku' => $this->inventoryItem->sku,
            ]),
            'received_quantity' => $this->received_quantity,
            'accepted_quantity' => $this->accepted_quantity,
            'rejected_quantity' => $this->rejected_quantity,
            'unit' => $this->unit,
            'lot_number' => $this->lot_number,
            'batch_number' => $this->batch_number,
            'expires_at' => $this->expires_at?->toDateString(),
            'unit_cost' => $this->unit_cost,
            'rejection_reason' => $this->rejection_reason,
        ];
    }
}
