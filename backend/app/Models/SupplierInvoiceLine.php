<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\SupplierInvoiceLineFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class SupplierInvoiceLine extends Model
{
    /** @use HasFactory<SupplierInvoiceLineFactory> */
    use HasFactory;

    protected $fillable = [
        'uuid', 'supplier_invoice_id', 'purchase_order_line_id', 'goods_receipt_line_id',
        'inventory_item_id', 'quantity', 'unit', 'unit_price',
        'tax_rate', 'tax_amount', 'line_total',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'tax_rate' => 'decimal:3',
            'tax_amount' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (SupplierInvoiceLine $line) => $line->uuid ??= (string) Str::uuid());
    }

    public function supplierInvoice(): BelongsTo
    {
        return $this->belongsTo(SupplierInvoice::class);
    }

    public function purchaseOrderLine(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderLine::class);
    }

    public function goodsReceiptLine(): BelongsTo
    {
        return $this->belongsTo(GoodsReceiptLine::class);
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }
}
