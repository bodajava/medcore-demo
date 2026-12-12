<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\BranchStatus;
use App\Models\Branch;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class BranchFactory extends Factory
{
    protected $model = Branch::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'code' => 'BR-'.$this->faker->unique()->randomNumber(5),
            'name' => $this->faker->city().' Branch',
            'name_ar' => $this->faker->city().' فرع',
            'email' => $this->faker->companyEmail(),
            'phone' => $this->faker->phoneNumber(),
            'is_main' => false,
            'status' => BranchStatus::Active,
        ];
    }

    public function main(): static
    {
        return $this->state(fn (array $attrs) => ['is_main' => true]);
    }
}
