<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Medication;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use Illuminate\Database\Eloquent\Factories\Factory;

class PrescriptionItemFactory extends Factory
{
    protected $model = PrescriptionItem::class;

    public function definition(): array
    {
        return [
            'prescription_id' => Prescription::factory(),
            'medication_id' => Medication::factory(),
            'dose' => $this->faker->randomElement(['1 tab', '5 ml']),
            'route' => $this->faker->randomElement(['oral', 'topical', 'IV']),
            'frequency' => $this->faker->randomElement(['twice daily', 'once daily']),
            'duration' => $this->faker->randomElement(['7 days', '14 days']),
            'quantity' => '30.000',
            'instructions' => null,
            'substitution_allowed' => false,
        ];
    }
}
