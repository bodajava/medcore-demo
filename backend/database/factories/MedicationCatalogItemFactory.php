<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\MedicationCatalogStatus;
use App\Models\MedicationCatalogItem;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<MedicationCatalogItem>
 */
class MedicationCatalogItemFactory extends Factory
{
    protected $model = MedicationCatalogItem::class;

    public function definition(): array
    {
        $generic = 'Acetaminophen '.$this->faker->numberBetween(1, 9999);

        return [
            'uuid' => (string) Str::uuid(),
            'source_code' => 'SRC-'.$this->faker->unique()->numberBetween(10000, 99999),
            'registration_number' => 'REG-'.$this->faker->unique()->numberBetween(100000, 999999),
            'gtin' => null,
            'barcode' => null,
            'sku' => null,
            'generic_name' => $generic,
            'brand_name' => 'Brand-'.$this->faker->numberBetween(1, 999),
            'name_ar' => 'اسم-'.$this->faker->numberBetween(1, 999),
            'scientific_name' => null,
            'active_ingredient' => 'paracetamol',
            'dosage_form' => 'tablet',
            'strength' => '500 mg',
            'strength_value' => 500,
            'strength_unit' => 'mg',
            'route' => 'oral',
            'package_size' => '20',
            'package_unit' => 'tablet',
            'manufacturer' => $this->faker->company(),
            'country_of_origin' => 'SA',
            'atc_code' => null,
            'controlled_substance' => false,
            'requires_prescription' => true,
            'cold_chain' => false,
            'status' => MedicationCatalogStatus::Active,
            'source_name' => 'test',
            'source_version' => '1.0',
            'row_fingerprint' => sha1((string) Str::uuid()),
            'imported_at' => now(),
        ];
    }
}
