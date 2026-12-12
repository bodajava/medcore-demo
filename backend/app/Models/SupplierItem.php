<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\SupplierItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierItem extends Model
{
    /** @use HasFactory<SupplierItemFactory> */
    use HasFactory;

    protected $fillable = [
        'supplier_id', 'inventory_item_id', 'supplier_sku', 'unit_price', 'currency',
        'minimum_order_quantity', 'lead_time_days', 'is_preferred', 'last_purchase_price',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'minimum_order_quantity' => 'decimal:3',
            'lead_time_days' => 'integer',
            'is_preferred' => 'boolean',
            'last_purchase_price' => 'decimal:2',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }
}
