<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MedicationDuplicatePolicy;
use App\Enums\MedicationImportFileType;
use App\Enums\MedicationImportMode;
use App\Enums\MedicationImportStatus;
use Database\Factories\MedicationImportJobFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class MedicationImportJob extends Model
{
    /** @use HasFactory<MedicationImportJobFactory> */
    use HasFactory;

    protected $fillable = [
        'uuid', 'company_id', 'requested_by', 'original_filename', 'storage_disk',
        'storage_path', 'file_type', 'file_size', 'file_checksum', 'import_mode',
        'duplicate_policy', 'status', 'total_rows', 'processed_rows', 'inserted_rows',
        'updated_rows', 'skipped_rows', 'duplicate_rows', 'failed_rows', 'error_count',
        'chunk_count', 'current_chunk', 'last_processed_row', 'started_at',
        'last_progress_at', 'completed_at', 'cancelled_at', 'failure_code',
        'sanitized_failure_message', 'mapping_json', 'options_json', 'dry_run_json',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'file_size' => 'integer',
            'import_mode' => MedicationImportMode::class,
            'duplicate_policy' => MedicationDuplicatePolicy::class,
            'file_type' => MedicationImportFileType::class,
            'status' => MedicationImportStatus::class,
            'mapping_json' => 'array',
            'options_json' => 'array',
            'dry_run_json' => 'array',
            'started_at' => 'datetime',
            'last_progress_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (MedicationImportJob $job) {
            if ($job->uuid === null) {
                $job->uuid = (string) Str::uuid();
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function chunks(): HasMany
    {
        return $this->hasMany(MedicationImportChunk::class, 'import_job_id');
    }

    public function errors(): HasMany
    {
        return $this->hasMany(MedicationImportError::class, 'import_job_id');
    }

    public function isTerminal(): bool
    {
        return in_array($this->status->value, MedicationImportStatus::terminal(), true);
    }
}
