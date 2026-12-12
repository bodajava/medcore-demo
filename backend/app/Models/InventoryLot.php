<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InventoryLotStatus;
use Database\Factories\InventoryLotFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class InventoryLot extends Model
{
    /** @use HasFactory<InventoryLotFactory> */
    use HasFactory;

    protected $fillable = [
        'uuid', 'company_id', 'inventory_item_id', 'warehouse_id', 'warehouse_location_id',
        'goods_receipt_line_id', 'medication_batch_id', 'lot_number', 'batch_number',
        'manufactured_at', 'expires_at', 'received_quantity', 'available_quantity',
        'reserved_quantity', 'quarantined_quantity', 'unit_cost', 'status',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'manufactured_at' => 'date',
            'expires_at' => 'date',
            'received_quantity' => 'decimal:3',
            'available_quantity' => 'decimal:3',
            'reserved_quantity' => 'decimal:3',
            'quarantined_quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'status' => InventoryLotStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (InventoryLot $lot) {
            if ($lot->uuid === null) {
                $lot->uuid = (string) Str::uuid();
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function warehouseLocation(): BelongsTo
    {
        return $this->belongsTo(WarehouseLocation::class);
    }

    public function goodsReceiptLine(): BelongsTo
    {
        return $this->belongsTo(GoodsReceiptLine::class);
    }

    public function medicationBatch(): BelongsTo
    {
        return $this->belongsTo(MedicationBatch::class, 'medication_batch_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
