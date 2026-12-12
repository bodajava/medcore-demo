<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\MedicationImportChunk;
use App\Models\MedicationImportJob;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MedicationImportChunk>
 */
class MedicationImportChunkFactory extends Factory
{
    protected $model = MedicationImportChunk::class;

    public function definition(): array
    {
        return [
            'import_job_id' => MedicationImportJob::factory(),
            'chunk_number' => 1,
            'start_row' => 1,
            'end_row' => 1000,
            'status' => 'pending',
        ];
    }
}
