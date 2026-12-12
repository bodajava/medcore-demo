<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'code' => $this->code,
            'name' => $this->name,
            'name_ar' => $this->name_ar,
            'type' => $this->type,
            'floor' => $this->floor,
            'gender_restriction' => $this->gender_restriction,
            'capacity' => $this->capacity,
            'status' => $this->status,
            'metadata' => $this->metadata,
            'rooms_count' => $this->whenCounted('rooms'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
