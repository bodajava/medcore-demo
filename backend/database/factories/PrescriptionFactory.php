<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PrescriptionStatus;
use App\Models\Company;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PrescriptionFactory extends Factory
{
    protected $model = Prescription::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'branch_id' => null,
            'patient_id' => Patient::factory(),
            'doctor_id' => null,
            'appointment_id' => null,
            'prescription_number' => 'RX-'.$this->faker->unique()->randomNumber(6),
            'status' => PrescriptionStatus::Active,
            'prescribed_at' => now(),
            'notes' => null,
            'created_by' => User::factory(),
        ];
    }
}
