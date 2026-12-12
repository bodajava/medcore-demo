<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\GoodsReceiptLineFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class GoodsReceiptLine extends Model
{
    /** @use HasFactory<GoodsReceiptLineFactory> */
    use HasFactory;

    protected $fillable = [
        'uuid', 'goods_receipt_id', 'purchase_order_line_id', 'inventory_item_id', 'warehouse_location_id',
        'received_quantity', 'accepted_quantity', 'rejected_quantity', 'unit',
        'lot_number', 'batch_number', 'manufactured_at', 'expires_at',
        'serial_number', 'unit_cost', 'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'received_quantity' => 'decimal:3',
            'accepted_quantity' => 'decimal:3',
            'rejected_quantity' => 'decimal:3',
            'manufactured_at' => 'date',
            'expires_at' => 'date',
            'unit_cost' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (GoodsReceiptLine $line) => $line->uuid ??= (string) Str::uuid());
    }

    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class);
    }

    public function purchaseOrderLine(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderLine::class);
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function warehouseLocation(): BelongsTo
    {
        return $this->belongsTo(WarehouseLocation::class);
    }
}
