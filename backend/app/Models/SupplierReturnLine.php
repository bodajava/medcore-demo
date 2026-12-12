<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\SupplierReturnLineFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class SupplierReturnLine extends Model
{
    /** @use HasFactory<SupplierReturnLineFactory> */
    use HasFactory;

    protected $fillable = [
        'uuid', 'supplier_return_id', 'inventory_item_id', 'inventory_lot_id',
        'quantity', 'unit_cost', 'reason', 'line_total',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (SupplierReturnLine $line) => $line->uuid ??= (string) Str::uuid());
    }

    public function supplierReturn(): BelongsTo
    {
        return $this->belongsTo(SupplierReturn::class);
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function inventoryLot(): BelongsTo
    {
        return $this->belongsTo(InventoryLot::class);
    }
}
