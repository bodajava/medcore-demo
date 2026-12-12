<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\EncounterVitalsSource;
use App\Models\Encounter;
use App\Models\EncounterVital;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class EncounterVitalFactory extends Factory
{
    protected $model = EncounterVital::class;

    public function definition(): array
    {
        return [
            'encounter_id' => Encounter::factory(),
            'temperature' => $this->faker->randomFloat(1, 36.0, 39.0),
            'pulse' => $this->faker->numberBetween(60, 100),
            'respiratory_rate' => $this->faker->numberBetween(12, 20),
            'systolic_bp' => $this->faker->numberBetween(100, 140),
            'diastolic_bp' => $this->faker->numberBetween(60, 90),
            'spo2' => $this->faker->numberBetween(95, 100),
            'weight' => null,
            'height' => null,
            'bmi' => null,
            'pain_score' => null,
            'recorded_at' => now(),
            'recorded_by' => User::factory(),
            'source' => EncounterVitalsSource::Doctor,
        ];
    }
}
