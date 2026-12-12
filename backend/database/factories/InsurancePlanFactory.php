<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InsurancePlanStatus;
use App\Enums\InsurancePlanType;
use App\Models\Company;
use App\Models\InsurancePayer;
use App\Models\InsurancePlan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class InsurancePlanFactory extends Factory
{
    protected $model = InsurancePlan::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'insurance_payer_id' => InsurancePayer::factory(),
            'code' => 'PLN-'.$this->faker->unique()->randomNumber(5),
            'name' => $this->faker->words(2, true).' Plan',
            'plan_type' => InsurancePlanType::Ppo,
            'coverage_percentage' => 80.00,
            'deductible_amount' => '200.00',
            'copay_amount' => '25.00',
            'annual_limit' => null,
            'requires_pre_authorization' => false,
            'effective_from' => now()->subYear()->toDateString(),
            'effective_to' => now()->addYear()->toDateString(),
            'status' => InsurancePlanStatus::Active,
        ];
    }
}
