<?php

declare(strict_types=1);

namespace App\Http\Resources\Inventory;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockTransferLineResource extends JsonResource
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
            'requested_quantity' => $this->requested_quantity,
            'shipped_quantity' => $this->shipped_quantity,
            'received_quantity' => $this->received_quantity,
        ];
    }
}
