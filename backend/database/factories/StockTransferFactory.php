<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\StockTransferStatus;
use App\Models\Company;
use App\Models\StockTransfer;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class StockTransferFactory extends Factory
{
    protected $model = StockTransfer::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'source_warehouse_id' => Warehouse::factory(),
            'destination_warehouse_id' => Warehouse::factory(),
            'transfer_number' => 'TR-'.$this->faker->unique()->randomNumber(6),
            'requested_by' => User::factory(),
            'status' => StockTransferStatus::Draft,
        ];
    }
}
