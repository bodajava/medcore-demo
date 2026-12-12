<?php

declare(strict_types=1);

namespace App\Http\Resources\Inventory;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InventoryLotResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'lot_number' => $this->lot_number,
            'batch_number' => $this->batch_number,
            'manufactured_at' => $this->manufactured_at?->toDateString(),
            'expires_at' => $this->expires_at?->toDateString(),
            'received_quantity' => $this->received_quantity,
            'available_quantity' => $this->available_quantity,
            'reserved_quantity' => $this->reserved_quantity,
            'quarantined_quantity' => $this->quarantined_quantity,
            'unit_cost' => $this->unit_cost,
            'status' => $this->status?->value,
            'expired' => $this->isExpired(),
            'item' => $this->whenLoaded('inventoryItem', fn () => [
                'uuid' => $this->inventoryItem->uuid,
                'name' => $this->inventoryItem->name,
                'sku' => $this->inventoryItem->sku,
            ]),
            'warehouse' => $this->whenLoaded('warehouse', fn () => [
                'uuid' => $this->warehouse->uuid,
                'name' => $this->warehouse->name,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
