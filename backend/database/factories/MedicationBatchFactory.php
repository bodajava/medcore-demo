<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Medication;
use App\Models\MedicationBatch;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class MedicationBatchFactory extends Factory
{
    protected $model = MedicationBatch::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'branch_id' => Branch::factory(),
            'medication_id' => Medication::factory(),
            'batch_number' => 'B-'.$this->faker->unique()->randomNumber(6),
            'expiry_date' => now()->addYear()->toDateString(),
            'quantity_received' => '100.000',
            'quantity_available' => '100.000',
            'unit_cost' => (string) $this->faker->randomFloat(2, 1, 50),
            'supplier' => $this->faker->company(),
            'received_at' => now(),
        ];
    }

    public function expiring(): static
    {
        return $this->state(fn (array $a) => ['expiry_date' => now()->addMonth()->toDateString()]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $a) => ['expiry_date' => now()->subDay()->toDateString()]);
    }
}
