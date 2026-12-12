<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EncounterVitalsSource;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EncounterVital extends Model
{
    use HasFactory;

    protected $fillable = [
        'encounter_id', 'temperature', 'pulse', 'respiratory_rate', 'systolic_bp',
        'diastolic_bp', 'spo2', 'weight', 'height', 'bmi', 'pain_score',
        'recorded_at', 'recorded_by', 'source',
    ];

    protected function casts(): array
    {
        return [
            'temperature' => 'decimal:1',
            'pulse' => 'integer',
            'respiratory_rate' => 'integer',
            'systolic_bp' => 'integer',
            'diastolic_bp' => 'integer',
            'spo2' => 'integer',
            'weight' => 'decimal:2',
            'height' => 'decimal:2',
            'bmi' => 'decimal:1',
            'pain_score' => 'integer',
            'recorded_at' => 'datetime',
            'source' => EncounterVitalsSource::class,
        ];
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
