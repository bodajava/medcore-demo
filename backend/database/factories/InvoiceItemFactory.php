<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InvoiceItemType;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Database\Eloquent\Factories\Factory;

class InvoiceItemFactory extends Factory
{
    protected $model = InvoiceItem::class;

    public function definition(): array
    {
        $quantity = $this->faker->numberBetween(1, 5);
        $unitPrice = $this->faker->randomFloat(2, 10, 500);

        return [
            'invoice_id' => Invoice::factory(),
            'item_type' => InvoiceItemType::Consultation,
            'code' => null,
            'description' => $this->faker->sentence(4),
            'quantity' => $quantity,
            'unit_price' => (string) $unitPrice,
            'discount_amount' => '0.00',
            'tax_rate' => '0.00',
            'tax_amount' => '0.00',
            'line_total' => (string) round($quantity * $unitPrice, 2),
        ];
    }
}
