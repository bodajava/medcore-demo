<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InventoryItemStatus;
use App\Enums\InventoryItemType;
use Database\Factories\InventoryItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class InventoryItem extends Model
{
    /** @use HasFactory<InventoryItemFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid', 'company_id', 'item_type', 'medication_id', 'sku', 'barcode',
        'name', 'name_ar', 'category', 'base_unit', 'purchase_unit', 'conversion_factor',
        'track_lots', 'track_expiry', 'track_serials', 'status',
        'minimum_stock', 'maximum_stock', 'reorder_point', 'preferred_supplier_id',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'item_type' => InventoryItemType::class,
            'conversion_factor' => 'decimal:4',
            'track_lots' => 'boolean',
            'track_expiry' => 'boolean',
            'track_serials' => 'boolean',
            'status' => InventoryItemStatus::class,
            'minimum_stock' => 'decimal:3',
            'maximum_stock' => 'decimal:3',
            'reorder_point' => 'decimal:3',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (InventoryItem $item) {
            if ($item->uuid === null) {
                $item->uuid = (string) Str::uuid();
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function medication(): BelongsTo
    {
        return $this->belongsTo(Medication::class, 'medication_id');
    }

    public function preferredSupplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'preferred_supplier_id');
    }

    public function balances(): HasMany
    {
        return $this->hasMany(InventoryBalance::class);
    }

    public function lots(): HasMany
    {
        return $this->hasMany(InventoryLot::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }
}
