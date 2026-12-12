<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InsurancePayerStatus;
use App\Enums\InsurancePayerType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class InsurancePayer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid', 'company_id', 'code', 'name', 'name_ar', 'payer_type',
        'contact_email', 'contact_phone', 'claims_email', 'electronic_payer_code',
        'status', 'payment_terms_days', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'payer_type' => InsurancePayerType::class,
            'status' => InsurancePayerStatus::class,
            'payment_terms_days' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (InsurancePayer $payer) {
            if ($payer->uuid === null) {
                $payer->uuid = (string) Str::uuid();
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function plans(): HasMany
    {
        return $this->hasMany(InsurancePlan::class, 'insurance_payer_id');
    }
}
