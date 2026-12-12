<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\GoodsReceiptStatus;
use App\Models\Branch;
use App\Models\Company;
use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class GoodsReceiptFactory extends Factory
{
    protected $model = GoodsReceipt::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'branch_id' => Branch::factory(),
            'warehouse_id' => Warehouse::factory(),
            'supplier_id' => Supplier::factory(),
            'purchase_order_id' => PurchaseOrder::factory(),
            'receipt_number' => 'GR-'.$this->faker->unique()->randomNumber(6),
            'received_at' => now()->toDateString(),
            'received_by' => User::factory(),
            'status' => GoodsReceiptStatus::Draft,
        ];
    }
}
