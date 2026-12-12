<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Appointment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid', 'company_id', 'branch_id', 'patient_id', 'doctor_id',
        'appointment_number', 'appointment_date', 'start_at', 'end_at',
        'status', 'type', 'reason', 'notes', 'cancellation_reason',
        'cancelled_at', 'checked_in_at', 'completed_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'appointment_date' => 'date',
            'start_at' => 'string',
            'end_at' => 'string',
            'cancelled_at' => 'datetime',
            'checked_in_at' => 'datetime',
            'completed_at' => 'datetime',
            'status' => AppointmentStatus::class,
            'type' => AppointmentType::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Appointment $app) {
            if ($app->uuid === null) {
                $app->uuid = (string) Str::uuid();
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

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function consultation(): HasOne
    {
        return $this->hasOne(Consultation::class);
    }
}
