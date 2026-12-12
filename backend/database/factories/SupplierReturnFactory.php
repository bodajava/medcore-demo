<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SupplierReturnStatus;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Supplier;
use App\Models\SupplierReturn;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class SupplierReturnFactory extends Factory
{
    protected $model = SupplierReturn::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'branch_id' => Branch::factory(),
            'supplier_id' => Supplier::factory(),
            'warehouse_id' => Warehouse::factory(),
            'return_number' => 'SR-'.$this->faker->unique()->randomNumber(6),
            'status' => SupplierReturnStatus::Draft,
            'reason' => $this->faker->sentence(),
            'total_amount' => 0,
            'created_by' => User::factory(),
        ];
    }
}
