<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class NursingVital extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'branch_id',
        'uuid',
        'admission_id',
        'patient_id',
        'recorded_by',
        'recorded_at',
        'temperature',
        'pulse',
        'respiratory_rate',
        'systolic_bp',
        'diastolic_bp',
        'oxygen_saturation',
        'blood_glucose',
        'weight',
        'height',
        'pain_score',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
            'temperature' => 'decimal:2',
            'pulse' => 'integer',
            'respiratory_rate' => 'integer',
            'systolic_bp' => 'integer',
            'diastolic_bp' => 'integer',
            'oxygen_saturation' => 'integer',
            'blood_glucose' => 'decimal:2',
            'weight' => 'decimal:2',
            'height' => 'decimal:2',
            'pain_score' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (NursingVital $vital) {
            if ($vital->uuid === null) {
                $vital->uuid = (string) Str::uuid();
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
