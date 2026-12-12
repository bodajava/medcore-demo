<?php

declare(strict_types=1);

namespace App\Http\Resources\Pharmacy;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MedicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'sku' => $this->sku,
            'generic_name' => $this->generic_name,
            'brand_name' => $this->brand_name,
            'name_ar' => $this->name_ar,
            'dosage_form' => $this->dosage_form,
            'strength' => $this->strength,
            'unit' => $this->unit,
            'barcode' => $this->barcode,
            'requires_prescription' => $this->requires_prescription,
            'controlled_substance' => $this->controlled_substance,
            'reorder_level' => $this->reorder_level,
            'status' => $this->status?->value,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
