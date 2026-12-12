<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Gender;
use App\Enums\PatientStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Patient extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid', 'company_id', 'branch_id', 'user_id', 'medical_record_number', 'name', 'name_ar',
        'national_id', 'date_of_birth', 'gender', 'phone', 'email', 'blood_type',
        'marital_status', 'nationality', 'address', 'emergency_contact',
        'insurance_provider', 'insurance_policy_number', 'insurance_expiry_date',
        'allergies', 'chronic_diseases', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'date_of_birth' => 'date',
            'address' => 'array',
            'emergency_contact' => 'array',
            'insurance_expiry_date' => 'date',
            'allergies' => 'array',
            'chronic_diseases' => 'array',
            'gender' => Gender::class,
            'status' => PatientStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Patient $patient) {
            if ($patient->uuid === null) {
                $patient->uuid = (string) Str::uuid();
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class);
    }

    public function labOrders(): HasMany
    {
        return $this->hasMany(LabOrder::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
