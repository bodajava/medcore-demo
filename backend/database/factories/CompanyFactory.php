<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CompanyStatus;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CompanyFactory extends Factory
{
    protected $model = Company::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'code' => 'CMP-'.$this->faker->unique()->randomNumber(5),
            'name' => $this->faker->company(),
            'name_ar' => $this->faker->company(),
            'email' => $this->faker->unique()->companyEmail(),
            'phone' => $this->faker->phoneNumber(),
            'country_code' => 'SA',
            'timezone' => 'Asia/Riyadh',
            'locale' => 'ar',
            'currency' => 'SAR',
            'status' => CompanyStatus::Active,
        ];
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attrs) => ['status' => CompanyStatus::Suspended]);
    }
}
