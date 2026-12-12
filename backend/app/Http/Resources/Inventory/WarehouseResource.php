<?php

declare(strict_types=1);

namespace App\Http\Resources\Inventory;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WarehouseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'code' => $this->code,
            'name' => $this->name,
            'name_ar' => $this->name_ar,
            'type' => $this->type?->value,
            'status' => $this->status?->value,
            'allow_negative_stock' => $this->allow_negative_stock,
            'branch' => $this->whenLoaded('branch', fn () => [
                'uuid' => $this->branch->uuid,
                'name' => $this->branch->name,
            ]),
            'locations' => WarehouseLocationResource::collection($this->whenLoaded('locations')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
