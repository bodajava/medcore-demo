<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class LabTestCatalog extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'lab_test_catalog';

    protected $fillable = [
        'uuid', 'company_id', 'code', 'name', 'name_ar', 'category',
        'specimen_type', 'unit', 'reference_range', 'price',
        'turnaround_minutes', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'reference_range' => 'array',
            'price' => 'decimal:2',
            'turnaround_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (LabTestCatalog $catalog) {
            if ($catalog->uuid === null) {
                $catalog->uuid = (string) Str::uuid();
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
