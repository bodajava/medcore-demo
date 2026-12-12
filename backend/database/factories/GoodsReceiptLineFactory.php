<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptLine;
use App\Models\InventoryItem;
use Illuminate\Database\Eloquent\Factories\Factory;

class GoodsReceiptLineFactory extends Factory
{
    protected $model = GoodsReceiptLine::class;

    public function definition(): array
    {
        return [
            'goods_receipt_id' => GoodsReceipt::factory(),
            'inventory_item_id' => InventoryItem::factory(),
            'received_quantity' => $this->faker->randomFloat(0, 1, 100),
            'accepted_quantity' => 0,
            'rejected_quantity' => 0,
            'unit' => 'unit',
            'unit_cost' => $this->faker->randomFloat(2, 1, 500),
        ];
    }
}
