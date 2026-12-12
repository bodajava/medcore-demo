<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InventoryMovementType;
use App\Models\Company;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class InventoryMovementFactory extends Factory
{
    protected $model = InventoryMovement::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'warehouse_id' => Warehouse::factory(),
            'inventory_item_id' => InventoryItem::factory(),
            'type' => InventoryMovementType::Receive,
            'quantity' => 10,
            'unit_cost' => 10,
            'occurred_at' => now(),
        ];
    }
}
