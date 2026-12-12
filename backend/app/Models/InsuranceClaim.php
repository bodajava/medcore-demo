<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InsuranceClaimStatus;
use App\Enums\InsuranceClaimType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class InsuranceClaim extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid', 'company_id', 'branch_id', 'patient_id', 'invoice_id',
        'claim_number', 'provider', 'policy_number', 'status',
        'submitted_amount', 'approved_amount', 'rejected_amount',
        'submitted_at', 'processed_at', 'rejection_reason',
        'payer_id', 'plan_id', 'patient_policy_id', 'encounter_id',
        'pre_authorization_id', 'external_claim_number', 'claim_type',
        'total_claimed', 'total_approved', 'total_denied', 'total_paid',
        'patient_responsibility', 'adjudicated_at', 'closed_at', 'version',
        'parent_claim_id', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'status' => InsuranceClaimStatus::class,
            'claim_type' => InsuranceClaimType::class,
            'submitted_amount' => 'decimal:2',
            'approved_amount' => 'decimal:2',
            'rejected_amount' => 'decimal:2',
            'total_claimed' => 'decimal:2',
            'total_approved' => 'decimal:2',
            'total_denied' => 'decimal:2',
            'total_paid' => 'decimal:2',
            'patient_responsibility' => 'decimal:2',
            'submitted_at' => 'datetime',
            'processed_at' => 'datetime',
            'adjudicated_at' => 'datetime',
            'closed_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (InsuranceClaim $claim) {
            if ($claim->uuid === null) {
                $claim->uuid = (string) Str::uuid();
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

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(InsurancePayer::class, 'payer_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(InsurancePlan::class, 'plan_id');
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(PatientInsurancePolicy::class, 'patient_policy_id');
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }

    public function preAuthorization(): BelongsTo
    {
        return $this->belongsTo(InsurancePreAuthorization::class, 'pre_authorization_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function parentClaim(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_claim_id');
    }

    public function childClaims(): HasMany
    {
        return $this->hasMany(self::class, 'parent_claim_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InsuranceClaimLine::class, 'insurance_claim_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(InsuranceClaimSubmission::class, 'insurance_claim_id');
    }

    public function remittanceLines(): HasMany
    {
        return $this->hasMany(InsuranceRemittanceLine::class, 'insurance_claim_id');
    }
}
