<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\MedicationImportErrorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicationImportError extends Model
{
    /** @use HasFactory<MedicationImportErrorFactory> */
    use HasFactory;

    protected $fillable = [
        'import_job_id', 'row_number', 'column_name', 'error_code',
        'error_message', 'row_fingerprint', 'raw_value_preview',
    ];

    public function importJob(): BelongsTo
    {
        return $this->belongsTo(MedicationImportJob::class, 'import_job_id');
    }
}
