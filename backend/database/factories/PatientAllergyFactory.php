<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AllergySeverity;
use App\Enums\AllergyStatus;
use App\Models\Company;
use App\Models\Patient;
use App\Models\PatientAllergy;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PatientAllergyFactory extends Factory
{
    protected $model = PatientAllergy::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'patient_id' => Patient::factory(),
            'substance' => $this->faker->randomElement(['Penicillin', 'Amoxicillin', 'Aspirin', 'Sulfa', 'Latex', 'Peanuts']),
            'reaction' => $this->faker->randomElement(['Rash', 'Itching', 'Swelling', 'Anaphylaxis']),
            'severity' => AllergySeverity::Moderate,
            'status' => AllergyStatus::Active,
            'onset_date' => null,
            'recorded_by' => User::factory(),
        ];
    }
}
