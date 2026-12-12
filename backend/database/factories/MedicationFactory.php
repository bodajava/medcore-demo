<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\MedicationStatus;
use App\Models\Company;
use App\Models\Medication;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class MedicationFactory extends Factory
{
    protected $model = Medication::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'sku' => 'SKU-'.$this->faker->unique()->randomNumber(5),
            'generic_name' => $this->faker->words(2, true),
            'brand_name' => $this->faker->company(),
            'name_ar' => null,
            'dosage_form' => $this->faker->randomElement(['tablet', 'capsule', 'syrup', 'injection']),
            'strength' => $this->faker->randomElement(['10mg', '20mg', '250mg']),
            'unit' => $this->faker->randomElement(['tab', 'cap', 'ml']),
            'barcode' => null,
            'requires_prescription' => true,
            'controlled_substance' => false,
            'reorder_level' => 10,
            'status' => MedicationStatus::Active,
        ];
    }

    public function controlled(): static
    {
        return $this->state(fn (array $a) => ['controlled_substance' => true]);
    }
}
