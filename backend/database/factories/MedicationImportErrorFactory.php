<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\MedicationImportError;
use App\Models\MedicationImportJob;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MedicationImportError>
 */
class MedicationImportErrorFactory extends Factory
{
    protected $model = MedicationImportError::class;

    public function definition(): array
    {
        return [
            'import_job_id' => MedicationImportJob::factory(),
            'row_number' => 1,
            'column_name' => null,
            'error_code' => 'ROW_INVALID',
            'error_message' => 'The row is invalid.',
            'row_fingerprint' => null,
            'raw_value_preview' => null,
        ];
    }
}
