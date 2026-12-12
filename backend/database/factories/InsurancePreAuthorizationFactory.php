<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PreAuthorizationStatus;
use App\Models\Branch;
use App\Models\Company;
use App\Models\InsurancePreAuthorization;
use App\Models\Patient;
use App\Models\PatientInsurancePolicy;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class InsurancePreAuthorizationFactory extends Factory
{
    protected $model = InsurancePreAuthorization::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'branch_id' => Branch::factory(),
            'patient_id' => Patient::factory(),
            'patient_insurance_policy_id' => PatientInsurancePolicy::factory(),
            'encounter_id' => null,
            'requested_by' => null,
            'pre_authorization_number' => 'PA-'.$this->faker->unique()->randomNumber(6),
            'authorization_number' => null,
            'service_type' => 'inpatient_admission',
            'requested_amount' => '1000.00',
            'approved_amount' => null,
            'requested_at' => now(),
            'responded_at' => null,
            'valid_from' => null,
            'valid_to' => null,
            'status' => PreAuthorizationStatus::Draft,
            'denial_code' => null,
            'denial_reason' => null,
            'notes' => null,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PreAuthorizationStatus::Approved,
            'approved_amount' => $attributes['requested_amount'],
            'responded_at' => now(),
            'valid_from' => now()->toDateString(),
            'valid_to' => now()->addDays(30)->toDateString(),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PreAuthorizationStatus::Expired,
            'responded_at' => now()->subDays(40),
            'valid_to' => now()->subDays(10)->toDateString(),
        ]);
    }
}
