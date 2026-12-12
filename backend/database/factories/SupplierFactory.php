<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SupplierStatus;
use App\Models\Company;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class SupplierFactory extends Factory
{
    protected $model = Supplier::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'code' => 'SUP-'.$this->faker->unique()->randomNumber(5),
            'name' => $this->faker->company(),
            'name_ar' => $this->faker->company(),
            'email' => $this->faker->unique()->companyEmail(),
            'phone' => $this->faker->phoneNumber(),
            'payment_terms_days' => 30,
            'currency' => 'SAR',
            'status' => SupplierStatus::Active,
        ];
    }
}
