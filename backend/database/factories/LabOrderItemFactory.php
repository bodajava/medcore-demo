<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\LabItemStatus;
use App\Models\LabOrder;
use App\Models\LabOrderItem;
use App\Models\LabTestCatalog;
use Illuminate\Database\Eloquent\Factories\Factory;

class LabOrderItemFactory extends Factory
{
    protected $model = LabOrderItem::class;

    public function definition(): array
    {
        return [
            'lab_order_id' => LabOrder::factory(),
            'lab_test_catalog_id' => LabTestCatalog::factory(),
            'status' => LabItemStatus::Pending,
            'specimen_identifier' => null,
            'collected_at' => null,
            'received_at' => null,
            'resulted_at' => null,
            'verified_at' => null,
            'verified_by' => null,
        ];
    }
}
