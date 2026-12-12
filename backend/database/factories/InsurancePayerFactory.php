<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InsurancePayerStatus;
use App\Enums\InsurancePayerType;
use App\Models\Company;
use App\Models\InsurancePayer;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class InsurancePayerFactory extends Factory
{
    protected $model = InsurancePayer::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'code' => 'PAY-'.$this->faker->unique()->randomNumber(5),
            'name' => $this->faker->company().' Insurance',
            'name_ar' => null,
            'payer_type' => InsurancePayerType::Private,
            'contact_email' => $this->faker->safeEmail(),
            'contact_phone' => $this->faker->phoneNumber(),
            'claims_email' => $this->faker->safeEmail(),
            'electronic_payer_code' => null,
            'status' => InsurancePayerStatus::Active,
            'payment_terms_days' => 30,
            'created_by' => null,
        ];
    }
}
