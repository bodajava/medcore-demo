<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\EncounterStatus;
use App\Enums\EncounterType;
use App\Models\Company;
use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class EncounterFactory extends Factory
{
    protected $model = Encounter::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'branch_id' => null,
            'patient_id' => Patient::factory(),
            'doctor_id' => Doctor::factory(),
            'appointment_id' => null,
            'admission_id' => null,
            'encounter_number' => 'ENC-'.$this->faker->unique()->randomNumber(6),
            'type' => EncounterType::Outpatient,
            'status' => EncounterStatus::Draft,
            'chief_complaint' => null,
            'history_of_present_illness' => null,
            'examination_summary' => null,
            'assessment' => null,
            'plan' => null,
            'started_at' => now(),
            'ended_at' => null,
            'signed_at' => null,
            'signed_by' => null,
            'version' => 1,
            'created_by' => User::factory(),
            'updated_by' => null,
        ];
    }

    public function signed(): static
    {
        return $this->state(fn (array $a) => [
            'status' => EncounterStatus::Signed,
            'ended_at' => now(),
            'signed_at' => now(),
            'signed_by' => $a['created_by'],
        ]);
    }

    public function inProgress(): static
    {
        return $this->state(fn (array $a) => ['status' => EncounterStatus::InProgress]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $a) => ['status' => EncounterStatus::Cancelled]);
    }
}
