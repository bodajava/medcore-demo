<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\StockMovementType;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Medication;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class StockMovementFactory extends Factory
{
    protected $model = StockMovement::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'branch_id' => Branch::factory(),
            'medication_id' => Medication::factory(),
            'medication_batch_id' => MedicationBatch::factory(),
            'type' => StockMovementType::Receive,
            'quantity' => '10.000',
            'reference_type' => null,
            'reference_id' => null,
            'performed_by' => User::factory(),
            'occurred_at' => now(),
            'reason' => null,
        ];
    }
}
