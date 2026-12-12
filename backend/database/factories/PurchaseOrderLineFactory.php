<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\InventoryItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use Illuminate\Database\Eloquent\Factories\Factory;

class PurchaseOrderLineFactory extends Factory
{
    protected $model = PurchaseOrderLine::class;

    public function definition(): array
    {
        return [
            'purchase_order_id' => PurchaseOrder::factory(),
            'inventory_item_id' => InventoryItem::factory(),
            'ordered_quantity' => $this->faker->randomFloat(0, 1, 100),
            'received_quantity' => 0,
            'invoiced_quantity' => 0,
            'unit' => 'unit',
            'unit_price' => $this->faker->randomFloat(2, 1, 500),
            'discount_amount' => 0,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'line_total' => 0,
        ];
    }
}
