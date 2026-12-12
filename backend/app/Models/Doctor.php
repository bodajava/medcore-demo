<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DoctorStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Doctor extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid', 'company_id', 'user_id', 'employee_number', 'name', 'name_ar',
        'email', 'phone', 'specialty', 'department', 'license_number',
        'license_expiry_date', 'education', 'experience_years', 'consultation_fee',
        'status', 'rating', 'avatar', 'schedule',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'license_expiry_date' => 'date',
            'consultation_fee' => 'decimal:2',
            'rating' => 'decimal:2',
            'experience_years' => 'integer',
            'schedule' => 'array',
            'status' => DoctorStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Doctor $doctor) {
            if ($doctor->uuid === null) {
                $doctor->uuid = (string) Str::uuid();
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'doctor_branch')->withPivot('is_primary', 'consultation_fee_override')->withTimestamps();
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
