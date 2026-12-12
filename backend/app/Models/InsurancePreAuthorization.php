<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PreAuthorizationStatus;
use App\Support\SensitiveData;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class InsurancePreAuthorization extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid', 'company_id', 'branch_id', 'patient_id',
        'patient_insurance_policy_id', 'encounter_id', 'requested_by',
        'pre_authorization_number', 'authorization_number', 'service_type',
        'requested_amount', 'approved_amount', 'requested_at', 'responded_at',
        'valid_from', 'valid_to', 'status', 'denial_code', 'denial_reason',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'authorization_number' => 'encrypted',
            'requested_amount' => 'decimal:2',
            'approved_amount' => 'decimal:2',
            'requested_at' => 'datetime',
            'responded_at' => 'datetime',
            'valid_from' => 'date',
            'valid_to' => 'date',
            'status' => PreAuthorizationStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (InsurancePreAuthorization $preAuthorization) {
            if ($preAuthorization->uuid === null) {
                $preAuthorization->uuid = (string) Str::uuid();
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

    public function policy(): BelongsTo
    {
        return $this->belongsTo(PatientInsurancePolicy::class, 'patient_insurance_policy_id');
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function claims(): HasMany
    {
        return $this->hasMany(InsuranceClaim::class, 'pre_authorization_id');
    }

    public function getMaskedAuthorizationNumberAttribute(): ?string
    {
        return SensitiveData::maskIdentifier($this->authorization_number);
    }

    public function isCurrentlyValid(): bool
    {
        if (! in_array($this->status, [PreAuthorizationStatus::Approved, PreAuthorizationStatus::PartiallyApproved], true)) {
            return false;
        }

        $today = now()->toDateString();

        if ($this->valid_from && $this->valid_from->gt($today)) {
            return false;
        }

        if ($this->valid_to && $this->valid_to->lt($today)) {
            return false;
        }

        return true;
    }
}
