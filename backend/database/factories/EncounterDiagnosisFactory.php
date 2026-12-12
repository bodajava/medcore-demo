<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\DiagnosisType;
use App\Models\Encounter;
use App\Models\EncounterDiagnosis;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class EncounterDiagnosisFactory extends Factory
{
    protected $model = EncounterDiagnosis::class;

    public function definition(): array
    {
        return [
            'encounter_id' => Encounter::factory(),
            'code' => null,
            'coding_system' => null,
            'description' => $this->faker->sentence(4),
            'type' => DiagnosisType::Provisional,
            'is_primary' => false,
            'diagnosed_at' => now(),
            'diagnosed_by' => User::factory(),
        ];
    }

    public function primary(): static
    {
        return $this->state(fn (array $a) => ['is_primary' => true]);
    }

    public function icd10(): static
    {
        return $this->state(fn (array $a) => [
            'code' => $this->faker->regexify('[A-Z][0-9]{2}(\.[0-9])?'),
            'coding_system' => 'ICD-10',
        ]);
    }
}
