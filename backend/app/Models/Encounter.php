<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EncounterStatus;
use App\Enums\EncounterType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Encounter extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid', 'company_id', 'branch_id', 'patient_id', 'doctor_id',
        'appointment_id', 'admission_id', 'amended_from_id', 'encounter_number', 'type', 'status',
        'chief_complaint', 'history_of_present_illness', 'examination_summary',
        'assessment', 'plan', 'started_at', 'ended_at', 'signed_at', 'signed_by',
        'version', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'type' => EncounterType::class,
            'status' => EncounterStatus::class,
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'signed_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Encounter $encounter) {
            if ($encounter->uuid === null) {
                $encounter->uuid = (string) Str::uuid();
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

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    public function amendedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'amended_from_id');
    }

    public function amendments(): HasMany
    {
        return $this->hasMany(self::class, 'amended_from_id');
    }

    public function signedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function vitals(): HasMany
    {
        return $this->hasMany(EncounterVital::class)->orderByDesc('recorded_at');
    }

    public function diagnoses(): HasMany
    {
        return $this->hasMany(EncounterDiagnosis::class);
    }

    public function procedures(): HasMany
    {
        return $this->hasMany(EncounterProcedure::class);
    }

    public function primaryDiagnosis(): ?EncounterDiagnosis
    {
        return $this->diagnoses()->where('is_primary', true)->first();
    }
}
