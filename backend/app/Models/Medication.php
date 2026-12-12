<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MedicationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Medication extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid', 'company_id', 'catalog_item_id', 'sku', 'generic_name', 'brand_name',
        'name_ar', 'dosage_form', 'strength', 'unit', 'barcode', 'requires_prescription',
        'controlled_substance', 'reorder_level', 'status',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'requires_prescription' => 'boolean',
            'controlled_substance' => 'boolean',
            'reorder_level' => 'decimal:3',
            'status' => MedicationStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Medication $medication) {
            if ($medication->uuid === null) {
                $medication->uuid = (string) Str::uuid();
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function catalogItem(): BelongsTo
    {
        return $this->belongsTo(MedicationCatalogItem::class, 'catalog_item_id');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(MedicationBatch::class);
    }

    public function prescriptionItems(): HasMany
    {
        return $this->hasMany(PrescriptionItem::class);
    }
}
