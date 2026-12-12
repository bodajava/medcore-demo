<?php

declare(strict_types=1);

namespace App\Http\Resources\Procurement;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GoodsReceiptResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'receipt_number' => $this->receipt_number,
            'supplier_delivery_note' => $this->supplier_delivery_note,
            'received_at' => $this->received_at?->toDateString(),
            'status' => $this->status?->value,
            'notes' => $this->notes,
            'warehouse' => $this->whenLoaded('warehouse', fn () => [
                'uuid' => $this->warehouse->uuid,
                'name' => $this->warehouse->name,
            ]),
            'supplier' => $this->whenLoaded('supplier', fn () => [
                'uuid' => $this->supplier->uuid,
                'name' => $this->supplier->name,
            ]),
            'purchase_order' => $this->whenLoaded('purchaseOrder', fn () => [
                'uuid' => $this->purchaseOrder->uuid,
                'purchase_order_number' => $this->purchaseOrder->purchase_order_number,
            ]),
            'lines' => GoodsReceiptLineResource::collection($this->whenLoaded('lines')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
