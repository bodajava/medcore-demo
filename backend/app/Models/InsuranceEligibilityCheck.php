<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EligibilityCheckStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class InsuranceEligibilityCheck extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid', 'company_id', 'branch_id', 'patient_insurance_policy_id',
        'encounter_id', 'checked_at', 'checked_by', 'status',
        'coverage_percentage', 'remaining_limit', 'deductible_remaining',
        'response_code', 'response_summary', 'raw_response_path', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'status' => EligibilityCheckStatus::class,
            'coverage_percentage' => 'decimal:2',
            'remaining_limit' => 'decimal:2',
            'deductible_remaining' => 'decimal:2',
            'checked_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (InsuranceEligibilityCheck $check) {
            if ($check->uuid === null) {
                $check->uuid = (string) Str::uuid();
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

    public function policy(): BelongsTo
    {
        return $this->belongsTo(PatientInsurancePolicy::class, 'patient_insurance_policy_id');
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }

    public function checkedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
