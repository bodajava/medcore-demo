<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Dispensing;
use App\Models\DispensingItem;
use App\Models\MedicationBatch;
use App\Models\PrescriptionItem;
use Illuminate\Database\Eloquent\Factories\Factory;

class DispensingItemFactory extends Factory
{
    protected $model = DispensingItem::class;

    public function definition(): array
    {
        return [
            'dispensing_id' => Dispensing::factory(),
            'prescription_item_id' => PrescriptionItem::factory(),
            'medication_batch_id' => MedicationBatch::factory(),
            'quantity_dispensed' => '10.000',
        ];
    }
}
