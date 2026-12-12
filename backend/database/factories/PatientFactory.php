<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Gender;
use App\Enums\PatientStatus;
use App\Models\Company;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PatientFactory extends Factory
{
    protected $model = Patient::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'branch_id' => null,
            'medical_record_number' => 'MRN-'.$this->faker->unique()->randomNumber(6),
            'name' => $this->faker->name(),
            'national_id' => (string) $this->faker->unique()->numerify('##########'),
            'date_of_birth' => $this->faker->date(),
            'gender' => Gender::Male,
            'phone' => $this->faker->phoneNumber(),
            'email' => $this->faker->email(),
            'status' => PatientStatus::Active,
            'address' => ['street' => $this->faker->streetAddress(), 'city' => $this->faker->city(), 'country' => $this->faker->country()],
            'allergies' => [],
            'chronic_diseases' => [],
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $a) => ['status' => PatientStatus::Inactive]);
    }

    public function critical(): static
    {
        return $this->state(fn (array $a) => ['status' => PatientStatus::Critical]);
    }
}
