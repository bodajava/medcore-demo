<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RemittanceStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class InsuranceRemittance extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid', 'company_id', 'branch_id', 'payer_id', 'remittance_number',
        'received_at', 'total_amount', 'unapplied_amount', 'status',
        'reference', 'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'received_at' => 'datetime',
            'total_amount' => 'decimal:2',
            'unapplied_amount' => 'decimal:2',
            'status' => RemittanceStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (InsuranceRemittance $remittance) {
            if ($remittance->uuid === null) {
                $remittance->uuid = (string) Str::uuid();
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

    public function payer(): BelongsTo
    {
        return $this->belongsTo(InsurancePayer::class, 'payer_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InsuranceRemittanceLine::class, 'remittance_id');
    }
}
