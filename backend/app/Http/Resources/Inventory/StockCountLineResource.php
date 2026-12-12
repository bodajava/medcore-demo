<?php

declare(strict_types=1);

namespace App\Http\Resources\Inventory;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockCountLineResource extends JsonResource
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
            'lot' => $this->whenLoaded('inventoryLot', fn () => [
                'uuid' => $this->inventoryLot->uuid,
                'lot_number' => $this->inventoryLot->lot_number,
            ]),
            'system_quantity' => $this->system_quantity,
            'counted_quantity' => $this->counted_quantity,
            'variance_quantity' => $this->variance_quantity,
            'variance_value' => $this->variance_value,
            'notes' => $this->notes,
        ];
    }
}
