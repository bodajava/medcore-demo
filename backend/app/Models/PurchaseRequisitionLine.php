<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RequisitionLineStatus;
use Database\Factories\PurchaseRequisitionLineFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PurchaseRequisitionLine extends Model
{
    /** @use HasFactory<PurchaseRequisitionLineFactory> */
    use HasFactory;

    protected $fillable = [
        'uuid', 'purchase_requisition_id', 'inventory_item_id', 'requested_quantity',
        'approved_quantity', 'unit', 'estimated_unit_price', 'justification', 'status',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'requested_quantity' => 'decimal:3',
            'approved_quantity' => 'decimal:3',
            'estimated_unit_price' => 'decimal:2',
            'status' => RequisitionLineStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (PurchaseRequisitionLine $line) => $line->uuid ??= (string) Str::uuid());
    }

    public function requisition(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequisition::class, 'purchase_requisition_id');
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }
}
