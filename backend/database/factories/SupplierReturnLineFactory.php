<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\InventoryItem;
use App\Models\SupplierReturn;
use App\Models\SupplierReturnLine;
use Illuminate\Database\Eloquent\Factories\Factory;

class SupplierReturnLineFactory extends Factory
{
    protected $model = SupplierReturnLine::class;

    public function definition(): array
    {
        return [
            'supplier_return_id' => SupplierReturn::factory(),
            'inventory_item_id' => InventoryItem::factory(),
            'quantity' => 5,
            'unit_cost' => 10,
            'reason' => $this->faker->sentence(),
            'line_total' => 50,
        ];
    }
}
