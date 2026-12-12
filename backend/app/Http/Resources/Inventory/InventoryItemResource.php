<?php

declare(strict_types=1);

namespace App\Http\Resources\Inventory;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InventoryItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'item_type' => $this->item_type?->value,
            'sku' => $this->sku,
            'barcode' => $this->barcode,
            'name' => $this->name,
            'name_ar' => $this->name_ar,
            'category' => $this->category,
            'base_unit' => $this->base_unit,
            'purchase_unit' => $this->purchase_unit,
            'conversion_factor' => $this->conversion_factor,
            'track_lots' => $this->track_lots,
            'track_expiry' => $this->track_expiry,
            'track_serials' => $this->track_serials,
            'status' => $this->status?->value,
            'minimum_stock' => $this->minimum_stock,
            'maximum_stock' => $this->maximum_stock,
            'reorder_point' => $this->reorder_point,
            'medication' => $this->whenLoaded('medication', fn () => [
                'uuid' => $this->medication->uuid,
                'generic_name' => $this->medication->generic_name,
                'sku' => $this->medication->sku,
            ]),
            'preferred_supplier' => $this->whenLoaded('preferredSupplier', fn () => [
                'uuid' => $this->preferredSupplier->uuid,
                'name' => $this->preferredSupplier->name,
            ]),
            'balance' => $this->when(
                $this->relationLoaded('balances') && $this->balances->isNotEmpty(),
                fn () => [
                    'on_hand' => (string) $this->balances->sum('on_hand'),
                    'available' => (string) $this->balances->sum('available'),
                    'reserved' => (string) $this->balances->sum('reserved'),
                    'in_transit' => (string) $this->balances->sum('in_transit'),
                ],
            ),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
