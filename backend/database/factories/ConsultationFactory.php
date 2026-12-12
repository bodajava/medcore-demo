<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ConsultationStatus;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Consultation;
use App\Models\Doctor;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ConsultationFactory extends Factory
{
    protected $model = Consultation::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'branch_id' => Branch::factory(),
            'appointment_id' => Appointment::factory(),
            'doctor_id' => Doctor::factory(),
            'patient_id' => Patient::factory(),
            'status' => ConsultationStatus::Waiting,
        ];
    }

    public function active(): self
    {
        return $this->state(fn (): array => [
            'status' => ConsultationStatus::Active,
            'started_at' => now(),
        ]);
    }
}
