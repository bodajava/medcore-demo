<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\MedicationImportChunkFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicationImportChunk extends Model
{
    /** @use HasFactory<MedicationImportChunkFactory> */
    use HasFactory;

    protected $fillable = [
        'import_job_id', 'chunk_number', 'start_row', 'end_row', 'status',
        'processed_count', 'inserted_count', 'updated_count', 'skipped_count',
        'failed_count', 'started_at', 'completed_at', 'retry_count', 'failure_code',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function importJob(): BelongsTo
    {
        return $this->belongsTo(MedicationImportJob::class, 'import_job_id');
    }
}
