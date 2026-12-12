<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\WarehouseStatus;
use App\Enums\WarehouseType;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class WarehouseFactory extends Factory
{
    protected $model = Warehouse::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'branch_id' => Branch::factory(),
            'code' => 'WH-'.$this->faker->unique()->randomNumber(5),
            'name' => $this->faker->city().' Warehouse',
            'name_ar' => 'مستودع '.$this->faker->city(),
            'type' => WarehouseType::Main,
            'status' => WarehouseStatus::Active,
            'allow_negative_stock' => false,
        ];
    }

    public function pharmacy(): static
    {
        return $this->state(fn (array $attrs) => ['type' => WarehouseType::Pharmacy]);
    }
}
