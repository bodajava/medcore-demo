<?php

declare(strict_types=1);

namespace App\Http\Resources\Laboratory;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LabTestCatalogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'code' => $this->code,
            'name' => $this->name,
            'name_ar' => $this->name_ar,
            'category' => $this->category,
            'specimen_type' => $this->specimen_type,
            'unit' => $this->unit,
            'reference_range' => $this->reference_range ?? [],
            'price' => $this->price,
            'turnaround_minutes' => $this->turnaround_minutes,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
