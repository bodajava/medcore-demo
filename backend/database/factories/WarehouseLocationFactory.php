<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class WarehouseLocationFactory extends Factory
{
    protected $model = WarehouseLocation::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'warehouse_id' => Warehouse::factory(),
            'code' => 'LOC-'.$this->faker->unique()->randomNumber(4),
            'name' => 'Location '.$this->faker->randomNumber(3),
            'zone' => $this->faker->randomLetter(),
            'status' => 'active',
        ];
    }
}
