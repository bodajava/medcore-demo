<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MedicationCatalogStatus;
use Database\Factories\MedicationCatalogItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class MedicationCatalogItem extends Model
{
    /** @use HasFactory<MedicationCatalogItemFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid', 'source_code', 'registration_number', 'gtin', 'barcode', 'sku',
        'generic_name', 'brand_name', 'name_ar', 'scientific_name', 'active_ingredient',
        'dosage_form', 'strength', 'strength_value', 'strength_unit', 'route',
        'package_size', 'package_unit', 'manufacturer', 'country_of_origin', 'atc_code',
        'controlled_substance', 'requires_prescription', 'cold_chain', 'status',
        'source_name', 'source_version', 'row_fingerprint', 'imported_at',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'strength_value' => 'decimal:6',
            'controlled_substance' => 'boolean',
            'requires_prescription' => 'boolean',
            'cold_chain' => 'boolean',
            'status' => MedicationCatalogStatus::class,
            'imported_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (MedicationCatalogItem $item) {
            if ($item->uuid === null) {
                $item->uuid = (string) Str::uuid();
            }
        });
    }

    public function sectorAssignments(): HasMany
    {
        return $this->hasMany(MedicationCatalogSectorAssignment::class, 'catalog_item_id');
    }

    public function companyMedications(): HasMany
    {
        return $this->hasMany(Medication::class, 'catalog_item_id');
    }
}
