<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\StockCountLineFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class StockCountLine extends Model
{
    /** @use HasFactory<StockCountLineFactory> */
    use HasFactory;

    protected $fillable = [
        'uuid', 'stock_count_id', 'inventory_item_id', 'inventory_lot_id',
        'system_quantity', 'counted_quantity', 'variance_quantity', 'variance_value', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'system_quantity' => 'decimal:3',
            'counted_quantity' => 'decimal:3',
            'variance_quantity' => 'decimal:3',
            'variance_value' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (StockCountLine $line) => $line->uuid ??= (string) Str::uuid());
    }

    public function stockCount(): BelongsTo
    {
        return $this->belongsTo(StockCount::class);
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
