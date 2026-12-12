<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\InventoryItem;
use App\Models\Supplier;
use App\Models\SupplierItem;
use Illuminate\Database\Eloquent\Factories\Factory;

class SupplierItemFactory extends Factory
{
    protected $model = SupplierItem::class;

    public function definition(): array
    {
        return [
            'supplier_id' => Supplier::factory(),
            'inventory_item_id' => InventoryItem::factory(),
            'unit_price' => $this->faker->randomFloat(2, 1, 500),
            'currency' => 'SAR',
            'minimum_order_quantity' => 1,
            'is_preferred' => false,
        ];
    }
}
