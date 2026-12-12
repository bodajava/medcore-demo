<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\DispensingStatus;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Dispensing;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class DispensingFactory extends Factory
{
    protected $model = Dispensing::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'branch_id' => Branch::factory(),
            'prescription_id' => Prescription::factory(),
            'dispensing_number' => 'DSP-'.$this->faker->unique()->randomNumber(6),
            'status' => DispensingStatus::Completed,
            'dispensed_at' => now(),
            'dispensed_by' => User::factory(),
            'notes' => null,
        ];
    }
}
