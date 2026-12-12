<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\LabOrderPriority;
use App\Enums\LabOrderStatus;
use App\Models\Company;
use App\Models\LabOrder;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class LabOrderFactory extends Factory
{
    protected $model = LabOrder::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'branch_id' => null,
            'patient_id' => Patient::factory(),
            'doctor_id' => null,
            'appointment_id' => null,
            'order_number' => 'LAB-'.$this->faker->unique()->randomNumber(6),
            'priority' => LabOrderPriority::Routine,
            'status' => LabOrderStatus::Ordered,
            'clinical_notes' => null,
            'ordered_at' => now(),
            'collected_at' => null,
            'completed_at' => null,
            'ordered_by' => User::factory(),
        ];
    }
}
