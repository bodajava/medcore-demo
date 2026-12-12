<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Doctor;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class AppointmentFactory extends Factory
{
    protected $model = Appointment::class;

    public function definition(): array
    {
        $start = $this->faker->time('H:i');
        $end = date('H:i', strtotime($start.' +30 minutes'));

        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'branch_id' => Branch::factory(),
            'patient_id' => Patient::factory(),
            'doctor_id' => Doctor::factory(),
            'appointment_number' => 'APT-'.$this->faker->unique()->randomNumber(6),
            'appointment_date' => $this->faker->date(),
            'start_at' => $start,
            'end_at' => $end,
            'status' => AppointmentStatus::Scheduled,
            'type' => AppointmentType::Consultation,
        ];
    }
}
