<?php

declare(strict_types=1);

namespace App\Http\Resources\Procurement;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseRequisitionLineResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'item' => $this->whenLoaded('inventoryItem', fn () => [
                'uuid' => $this->inventoryItem->uuid,
                'name' => $this->inventoryItem->name,
                'sku' => $this->inventoryItem->sku,
                'item_type' => $this->inventoryItem->item_type?->value,
            ]),
            'requested_quantity' => $this->requested_quantity,
            'approved_quantity' => $this->approved_quantity,
            'unit' => $this->unit,
            'estimated_unit_price' => $this->estimated_unit_price,
            'justification' => $this->justification,
            'status' => $this->status?->value,
        ];
    }
}
