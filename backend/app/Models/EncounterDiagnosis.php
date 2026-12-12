<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DiagnosisType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EncounterDiagnosis extends Model
{
    use HasFactory;

    protected $fillable = [
        'encounter_id', 'code', 'coding_system', 'description', 'type',
        'is_primary', 'diagnosed_at', 'diagnosed_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => DiagnosisType::class,
            'is_primary' => 'boolean',
            'diagnosed_at' => 'datetime',
        ];
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }

    public function diagnosedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diagnosed_by');
    }
}
