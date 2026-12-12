<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ChronicConditionStatus;
use App\Models\Company;
use App\Models\Patient;
use App\Models\PatientChronicCondition;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PatientChronicConditionFactory extends Factory
{
    protected $model = PatientChronicCondition::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'patient_id' => Patient::factory(),
            'code' => null,
            'coding_system' => null,
            'name' => $this->faker->randomElement(['Hypertension', 'Type 2 Diabetes', 'Asthma', 'COPD', 'Chronic Kidney Disease']),
            'diagnosed_on' => null,
            'status' => ChronicConditionStatus::Active,
            'notes' => null,
            'recorded_by' => User::factory(),
        ];
    }
}
