<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InventoryItemStatus;
use App\Enums\InventoryItemType;
use App\Models\Company;
use App\Models\InventoryItem;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class InventoryItemFactory extends Factory
{
    protected $model = InventoryItem::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'item_type' => InventoryItemType::MedicalSupply,
            'sku' => 'SKU-'.$this->faker->unique()->randomNumber(6),
            'name' => $this->faker->words(3, true),
            'name_ar' => $this->faker->words(2, true),
            'category' => 'general',
            'base_unit' => 'unit',
            'purchase_unit' => 'unit',
            'conversion_factor' => '1.0000',
            'track_lots' => false,
            'track_expiry' => false,
            'track_serials' => false,
            'status' => InventoryItemStatus::Active,
        ];
    }

    public function medicationItem(): static
    {
        return $this->state(fn (array $attrs) => [
            'item_type' => InventoryItemType::Medication,
            'track_lots' => true,
            'track_expiry' => true,
        ]);
    }
}
