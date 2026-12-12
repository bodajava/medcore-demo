<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\MedicationDuplicatePolicy;
use App\Enums\MedicationImportFileType;
use App\Enums\MedicationImportMode;
use App\Enums\MedicationImportStatus;
use App\Models\MedicationImportJob;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<MedicationImportJob>
 */
class MedicationImportJobFactory extends Factory
{
    protected $model = MedicationImportJob::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => null,
            'requested_by' => User::factory(),
            'original_filename' => 'catalog.csv',
            'storage_disk' => 's3',
            'storage_path' => 'imports/'.Str::uuid().'.csv',
            'file_type' => MedicationImportFileType::Csv,
            'file_size' => 1024,
            'file_checksum' => str_repeat('a', 64),
            'import_mode' => MedicationImportMode::Upsert,
            'duplicate_policy' => MedicationDuplicatePolicy::Skip,
            'status' => MedicationImportStatus::Uploaded,
        ];
    }
}
