<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InsurancePlanStatus;
use App\Enums\InsurancePlanType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class InsurancePlan extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid', 'company_id', 'insurance_payer_id', 'code', 'name',
        'plan_type', 'coverage_percentage', 'deductible_amount', 'copay_amount',
        'annual_limit', 'requires_pre_authorization', 'effective_from',
        'effective_to', 'status',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'plan_type' => InsurancePlanType::class,
            'coverage_percentage' => 'decimal:2',
            'deductible_amount' => 'decimal:2',
            'copay_amount' => 'decimal:2',
            'annual_limit' => 'decimal:2',
            'requires_pre_authorization' => 'boolean',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'status' => InsurancePlanStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (InsurancePlan $plan) {
            if ($plan->uuid === null) {
                $plan->uuid = (string) Str::uuid();
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(InsurancePayer::class, 'insurance_payer_id');
    }

    public function policies(): HasMany
    {
        return $this->hasMany(PatientInsurancePolicy::class, 'insurance_plan_id');
    }
}
