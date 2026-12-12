<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\MedicationSectorType;
use App\Models\MedicationCatalogItem;
use App\Models\MedicationCatalogSectorAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MedicationCatalogSectorAssignment>
 */
class MedicationCatalogSectorAssignmentFactory extends Factory
{
    protected $model = MedicationCatalogSectorAssignment::class;

    public function definition(): array
    {
        return [
            'catalog_item_id' => MedicationCatalogItem::factory(),
            'sector_type' => MedicationSectorType::Pharmacy,
            'enabled' => true,
            'restrictions' => null,
        ];
    }
}
