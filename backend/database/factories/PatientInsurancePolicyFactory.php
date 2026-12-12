<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PatientInsurancePolicyStatus;
use App\Enums\PolicyHolderRelationship;
use App\Models\Company;
use App\Models\InsurancePlan;
use App\Models\Patient;
use App\Models\PatientInsurancePolicy;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PatientInsurancePolicyFactory extends Factory
{
    protected $model = PatientInsurancePolicy::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'patient_id' => Patient::factory(),
            'insurance_plan_id' => InsurancePlan::factory(),
            'member_number' => 'MEM-'.$this->faker->unique()->numerify('########'),
            'policy_number' => 'POL-'.$this->faker->unique()->numerify('#########'),
            'group_number' => null,
            'holder_name' => $this->faker->name(),
            'holder_relationship' => PolicyHolderRelationship::Self,
            'effective_from' => now()->subYear()->toDateString(),
            'effective_to' => now()->addYear()->toDateString(),
            'is_primary' => true,
            'status' => PatientInsurancePolicyStatus::Active,
            'verified_at' => null,
            'verified_by' => null,
            'created_by' => null,
        ];
    }
}
