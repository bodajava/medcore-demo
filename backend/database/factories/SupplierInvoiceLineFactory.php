<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\InventoryItem;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceLine;
use Illuminate\Database\Eloquent\Factories\Factory;

class SupplierInvoiceLineFactory extends Factory
{
    protected $model = SupplierInvoiceLine::class;

    public function definition(): array
    {
        return [
            'supplier_invoice_id' => SupplierInvoice::factory(),
            'inventory_item_id' => InventoryItem::factory(),
            'quantity' => 10,
            'unit' => 'unit',
            'unit_price' => 10,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'line_total' => 100,
        ];
    }
}
