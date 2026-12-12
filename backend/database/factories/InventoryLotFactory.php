<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InventoryLotStatus;
use App\Models\Company;
use App\Models\InventoryItem;
use App\Models\InventoryLot;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class InventoryLotFactory extends Factory
{
    protected $model = InventoryLot::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'inventory_item_id' => InventoryItem::factory(),
            'warehouse_id' => Warehouse::factory(),
            'lot_number' => 'LOT-'.$this->faker->unique()->randomNumber(6),
            'received_quantity' => 100,
            'available_quantity' => 100,
            'reserved_quantity' => 0,
            'quarantined_quantity' => 0,
            'unit_cost' => 10,
            'status' => InventoryLotStatus::Available,
        ];
    }
}
