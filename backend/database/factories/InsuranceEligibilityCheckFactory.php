<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\EligibilityCheckStatus;
use App\Models\Branch;
use App\Models\Company;
use App\Models\InsuranceEligibilityCheck;
use App\Models\PatientInsurancePolicy;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class InsuranceEligibilityCheckFactory extends Factory
{
    protected $model = InsuranceEligibilityCheck::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'branch_id' => Branch::factory(),
            'patient_insurance_policy_id' => PatientInsurancePolicy::factory(),
            'encounter_id' => null,
            'checked_at' => now(),
            'checked_by' => null,
            'status' => EligibilityCheckStatus::Eligible,
            'coverage_percentage' => 80.00,
            'remaining_limit' => null,
            'deductible_remaining' => '200.00',
            'response_code' => 'ELIGIBLE',
            'response_summary' => null,
            'raw_response_path' => null,
            'expires_at' => now()->addDays(30),
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'expires_at' => now()->subDay(),
        ]);
    }
}
