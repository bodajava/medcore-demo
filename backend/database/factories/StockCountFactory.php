<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\StockCountStatus;
use App\Enums\StockCountType;
use App\Models\Branch;
use App\Models\Company;
use App\Models\StockCount;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class StockCountFactory extends Factory
{
    protected $model = StockCount::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'branch_id' => Branch::factory(),
            'warehouse_id' => Warehouse::factory(),
            'count_number' => 'SC-'.$this->faker->unique()->randomNumber(6),
            'type' => StockCountType::Full,
            'status' => StockCountStatus::Draft,
            'created_by' => User::factory(),
        ];
    }
}
