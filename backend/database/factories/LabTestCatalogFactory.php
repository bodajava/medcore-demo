<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Company;
use App\Models\LabTestCatalog;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class LabTestCatalogFactory extends Factory
{
    protected $model = LabTestCatalog::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'code' => 'TST-'.$this->faker->unique()->randomNumber(4),
            'name' => $this->faker->words(2, true),
            'name_ar' => null,
            'category' => $this->faker->randomElement(['hematology', 'biochemistry', 'serology', 'microbiology']),
            'specimen_type' => $this->faker->randomElement(['blood', 'urine', 'serum']),
            'unit' => $this->faker->randomElement(['mg/dL', 'g/L', 'IU/L', null]),
            'reference_range' => null,
            'price' => (string) $this->faker->randomFloat(2, 5, 200),
            'turnaround_minutes' => $this->faker->numberBetween(15, 480),
            'is_active' => true,
        ];
    }
}
