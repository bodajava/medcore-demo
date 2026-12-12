<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ProcedureStatus;
use App\Models\Encounter;
use App\Models\EncounterProcedure;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class EncounterProcedureFactory extends Factory
{
    protected $model = EncounterProcedure::class;

    public function definition(): array
    {
        return [
            'encounter_id' => Encounter::factory(),
            'code' => null,
            'coding_system' => null,
            'name' => $this->faker->words(3, true),
            'description' => null,
            'performed_at' => null,
            'performed_by' => null,
            'status' => ProcedureStatus::Planned,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (array $a) => [
            'status' => ProcedureStatus::Completed,
            'performed_at' => now(),
            'performed_by' => User::factory(),
        ]);
    }
}
