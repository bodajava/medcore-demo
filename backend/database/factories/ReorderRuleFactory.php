<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Company;
use App\Models\InventoryItem;
use App\Models\ReorderRule;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReorderRuleFactory extends Factory
{
    protected $model = ReorderRule::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'warehouse_id' => Warehouse::factory(),
            'inventory_item_id' => InventoryItem::factory(),
            'minimum_quantity' => 10,
            'reorder_point' => 25,
            'reorder_quantity' => 100,
            'maximum_quantity' => 500,
            'lead_time_days' => 7,
            'enabled' => true,
        ];
    }
}
