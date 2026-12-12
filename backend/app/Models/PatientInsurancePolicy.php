<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PatientInsurancePolicyStatus;
use App\Enums\PolicyHolderRelationship;
use App\Support\SensitiveData;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PatientInsurancePolicy extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid', 'company_id', 'patient_id', 'insurance_plan_id',
        'member_number', 'policy_number', 'group_number', 'holder_name',
        'holder_relationship', 'effective_from', 'effective_to', 'is_primary',
        'status', 'verified_at', 'verified_by', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'member_number' => 'encrypted',
            'policy_number' => 'encrypted',
            'group_number' => 'encrypted',
            'holder_relationship' => PolicyHolderRelationship::class,
            'effective_from' => 'date',
            'effective_to' => 'date',
            'is_primary' => 'boolean',
            'status' => PatientInsurancePolicyStatus::class,
            'verified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (PatientInsurancePolicy $policy) {
            if ($policy->uuid === null) {
                $policy->uuid = (string) Str::uuid();
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(InsurancePlan::class, 'insurance_plan_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function eligibilityChecks(): HasMany
    {
        return $this->hasMany(InsuranceEligibilityCheck::class, 'patient_insurance_policy_id');
    }

    public function preAuthorizations(): HasMany
    {
        return $this->hasMany(InsurancePreAuthorization::class, 'patient_insurance_policy_id');
    }

    public function claims(): HasMany
    {
        return $this->hasMany(InsuranceClaim::class, 'patient_policy_id');
    }

    public function getMaskedMemberNumberAttribute(): ?string
    {
        return SensitiveData::maskIdentifier($this->member_number);
    }

    public function getMaskedPolicyNumberAttribute(): ?string
    {
        return SensitiveData::maskIdentifier($this->policy_number);
    }

    public function getMaskedGroupNumberAttribute(): ?string
    {
        return SensitiveData::maskIdentifier($this->group_number);
    }

    public function isActiveOn(string $date): bool
    {
        if ($this->status !== PatientInsurancePolicyStatus::Active) {
            return false;
        }

        if ($this->effective_from && $this->effective_from->gt($date)) {
            return false;
        }

        if ($this->effective_to && $this->effective_to->lt($date)) {
            return false;
        }

        return true;
    }
}
