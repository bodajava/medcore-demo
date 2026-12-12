<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\StockTransferLineFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class StockTransferLine extends Model
{
    /** @use HasFactory<StockTransferLineFactory> */
    use HasFactory;

    protected $fillable = [
        'uuid', 'stock_transfer_id', 'inventory_item_id', 'inventory_lot_id',
        'requested_quantity', 'shipped_quantity', 'received_quantity',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'requested_quantity' => 'decimal:3',
            'shipped_quantity' => 'decimal:3',
            'received_quantity' => 'decimal:3',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (StockTransferLine $line) => $line->uuid ??= (string) Str::uuid());
    }

    public function stockTransfer(): BelongsTo
    {
        return $this->belongsTo(StockTransfer::class);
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
