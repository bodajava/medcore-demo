<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ReorderRuleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReorderRule extends Model
{
    /** @use HasFactory<ReorderRuleFactory> */
    use HasFactory;

    protected $fillable = [
        'company_id', 'branch_id', 'warehouse_id', 'inventory_item_id',
        'minimum_quantity', 'reorder_point', 'reorder_quantity', 'maximum_quantity',
        'preferred_supplier_id', 'lead_time_days', 'enabled',
    ];

    protected function casts(): array
    {
        return [
            'minimum_quantity' => 'decimal:3',
            'reorder_point' => 'decimal:3',
            'reorder_quantity' => 'decimal:3',
            'maximum_quantity' => 'decimal:3',
            'lead_time_days' => 'integer',
            'enabled' => 'boolean',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function preferredSupplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'preferred_supplier_id');
    }
}
