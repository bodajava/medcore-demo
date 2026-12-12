<?php

declare(strict_types=1);

namespace App\Http\Resources\Pharmacy;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MedicationCatalogItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'source_name' => $this->source_name,
            'source_code' => $this->source_code,
            'registration_number' => $this->registration_number,
            'gtin' => $this->gtin,
            'barcode' => $this->barcode,
            'sku' => $this->sku,
            'generic_name' => $this->generic_name,
            'brand_name' => $this->brand_name,
            'name_ar' => $this->name_ar,
            'scientific_name' => $this->scientific_name,
            'active_ingredient' => $this->active_ingredient,
            'dosage_form' => $this->dosage_form,
            'strength_value' => $this->strength_value,
            'strength_unit' => $this->strength_unit,
            'route' => $this->route,
            'package_size' => $this->package_size,
            'package_unit' => $this->package_unit,
            'manufacturer' => $this->manufacturer,
            'country_of_origin' => $this->country_of_origin,
            'atc_code' => $this->atc_code,
            'controlled_substance' => (bool) $this->controlled_substance,
            'requires_prescription' => (bool) $this->requires_prescription,
            'cold_chain' => (bool) $this->cold_chain,
            'status' => $this->status?->value,
            'sectors' => $this->whenLoaded('sectorAssignments', fn () => $this->sectorAssignments->pluck('sector_type')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
