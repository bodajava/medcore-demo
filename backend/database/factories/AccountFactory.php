<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AccountType;
use App\Models\Account;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class AccountFactory extends Factory
{
    protected $model = Account::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'code' => (string) $this->faker->unique()->numberBetween(1000, 9999),
            'name' => $this->faker->words(2, true),
            'name_ar' => null,
            'type' => AccountType::Asset,
            'parent_id' => null,
            'is_active' => true,
        ];
    }
}
