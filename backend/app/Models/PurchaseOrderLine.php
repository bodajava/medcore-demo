<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PurchaseOrderLineFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PurchaseOrderLine extends Model
{
    /** @use HasFactory<PurchaseOrderLineFactory> */
    use HasFactory;

    protected $fillable = [
        'uuid', 'purchase_order_id', 'inventory_item_id', 'ordered_quantity', 'received_quantity',
        'invoiced_quantity', 'unit', 'unit_price', 'discount_amount', 'tax_rate',
        'tax_amount', 'line_total', 'expected_delivery_at',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'ordered_quantity' => 'decimal:3',
            'received_quantity' => 'decimal:3',
            'invoiced_quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_rate' => 'decimal:3',
            'tax_amount' => 'decimal:2',
            'line_total' => 'decimal:2',
            'expected_delivery_at' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (PurchaseOrderLine $line) => $line->uuid ??= (string) Str::uuid());
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }
}
