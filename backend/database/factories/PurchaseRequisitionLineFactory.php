<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\RequisitionLineStatus;
use App\Models\InventoryItem;
use App\Models\PurchaseRequisition;
use App\Models\PurchaseRequisitionLine;
use Illuminate\Database\Eloquent\Factories\Factory;

class PurchaseRequisitionLineFactory extends Factory
{
    protected $model = PurchaseRequisitionLine::class;

    public function definition(): array
    {
        return [
            'purchase_requisition_id' => PurchaseRequisition::factory(),
            'inventory_item_id' => InventoryItem::factory(),
            'requested_quantity' => $this->faker->randomFloat(0, 1, 100),
            'unit' => 'unit',
            'estimated_unit_price' => $this->faker->randomFloat(2, 1, 500),
            'status' => RequisitionLineStatus::Pending,
        ];
    }
}
