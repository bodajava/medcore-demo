<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\MedicationImportTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class MedicationImportTemplate extends Model
{
    /** @use HasFactory<MedicationImportTemplateFactory> */
    use HasFactory;

    protected $fillable = [
        'uuid', 'name', 'source_name', 'column_mapping', 'required_columns',
        'defaults', 'is_active', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'column_mapping' => 'array',
            'required_columns' => 'array',
            'defaults' => 'array',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (MedicationImportTemplate $template) {
            if ($template->uuid === null) {
                $template->uuid = (string) Str::uuid();
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
