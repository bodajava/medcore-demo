<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\DoctorStatus;
use App\Models\Company;
use App\Models\Doctor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class DoctorFactory extends Factory
{
    protected $model = Doctor::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'user_id' => null,
            'employee_number' => 'EMP-DOC-'.$this->faker->unique()->randomNumber(5),
            'name' => 'Dr. '.$this->faker->name(),
            'phone' => $this->faker->phoneNumber(),
            'specialty' => $this->faker->word(),
            'consultation_fee' => $this->faker->randomFloat(2, 50, 500),
            'experience_years' => $this->faker->numberBetween(1, 30),
            'status' => DoctorStatus::Available,
            'rating' => $this->faker->randomFloat(2, 3, 5),
            'schedule' => [],
        ];
    }
}
