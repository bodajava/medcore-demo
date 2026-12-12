<?php

declare(strict_types=1);

namespace App\Http\Resources\Inventory;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReorderRuleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'minimum_quantity' => $this->minimum_quantity,
            'reorder_point' => $this->reorder_point,
            'reorder_quantity' => $this->reorder_quantity,
            'maximum_quantity' => $this->maximum_quantity,
            'lead_time_days' => $this->lead_time_days,
            'enabled' => $this->enabled,
            'item' => $this->whenLoaded('inventoryItem', fn () => [
                'uuid' => $this->inventoryItem->uuid,
                'name' => $this->inventoryItem->name,
                'sku' => $this->inventoryItem->sku,
            ]),
            'warehouse' => $this->whenLoaded('warehouse', fn () => [
                'uuid' => $this->warehouse->uuid,
                'name' => $this->warehouse->name,
            ]),
            'preferred_supplier' => $this->whenLoaded('preferredSupplier', fn () => [
                'uuid' => $this->preferredSupplier->uuid,
                'name' => $this->preferredSupplier->name,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
