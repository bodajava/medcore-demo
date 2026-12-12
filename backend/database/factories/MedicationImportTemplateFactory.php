<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\MedicationImportTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<MedicationImportTemplate>
 */
class MedicationImportTemplateFactory extends Factory
{
    protected $model = MedicationImportTemplate::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'name' => 'Default Catalog Template',
            'source_name' => 'default',
            'column_mapping' => [
                'generic_name' => 'generic_name',
                'brand_name' => 'brand_name',
                'gtin' => 'gtin',
            ],
            'required_columns' => ['generic_name'],
            'defaults' => [],
            'is_active' => true,
            'created_by' => User::factory(),
        ];
    }
}
