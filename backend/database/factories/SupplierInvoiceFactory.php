<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SupplierInvoiceStatus;
use App\Models\Company;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class SupplierInvoiceFactory extends Factory
{
    protected $model = SupplierInvoice::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'supplier_id' => Supplier::factory(),
            'supplier_invoice_number' => 'INV-'.$this->faker->unique()->randomNumber(6),
            'invoice_date' => now()->toDateString(),
            'currency' => 'SAR',
            'subtotal' => 0,
            'tax_amount' => 0,
            'total_amount' => 0,
            'paid_amount' => 0,
            'balance_due' => 0,
            'status' => SupplierInvoiceStatus::Draft,
        ];
    }
}
