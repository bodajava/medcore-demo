<?php

declare(strict_types=1);

namespace App\Http\Resources\Inventory;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockTransferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'transfer_number' => $this->transfer_number,
            'status' => $this->status->value,
            'requested_at' => $this->requested_at?->toIso8601String(),
            'shipped_at' => $this->shipped_at?->toIso8601String(),
            'received_at' => $this->received_at?->toIso8601String(),
            'notes' => $this->notes,
            'source_warehouse' => $this->whenLoaded('sourceWarehouse', fn () => [
                'uuid' => $this->sourceWarehouse->uuid,
                'name' => $this->sourceWarehouse->name,
            ]),
            'destination_warehouse' => $this->whenLoaded('destinationWarehouse', fn () => [
                'uuid' => $this->destinationWarehouse->uuid,
                'name' => $this->destinationWarehouse->name,
            ]),
            'lines' => StockTransferLineResource::collection($this->whenLoaded('lines')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
