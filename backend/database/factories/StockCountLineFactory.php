<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\InventoryItem;
use App\Models\StockCount;
use App\Models\StockCountLine;
use Illuminate\Database\Eloquent\Factories\Factory;

class StockCountLineFactory extends Factory
{
    protected $model = StockCountLine::class;

    public function definition(): array
    {
        return [
            'stock_count_id' => StockCount::factory(),
            'inventory_item_id' => InventoryItem::factory(),
            'system_quantity' => 100,
            'counted_quantity' => 100,
            'variance_quantity' => 0,
            'variance_value' => 0,
        ];
    }
}
