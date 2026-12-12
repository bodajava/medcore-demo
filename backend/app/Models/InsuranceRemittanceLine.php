<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InsuranceRemittanceLine extends Model
{
    use HasFactory;

    protected $fillable = [
        'remittance_id', 'insurance_claim_id', 'insurance_claim_line_id',
        'paid_amount', 'adjustment_amount', 'patient_responsibility',
        'adjustment_code', 'adjustment_reason',
    ];

    protected function casts(): array
    {
        return [
            'paid_amount' => 'decimal:2',
            'adjustment_amount' => 'decimal:2',
            'patient_responsibility' => 'decimal:2',
        ];
    }

    public function remittance(): BelongsTo
    {
        return $this->belongsTo(InsuranceRemittance::class, 'remittance_id');
    }

    public function claim(): BelongsTo
    {
        return $this->belongsTo(InsuranceClaim::class, 'insurance_claim_id');
    }

    public function claimLine(): BelongsTo
    {
        return $this->belongsTo(InsuranceClaimLine::class, 'insurance_claim_line_id');
    }
}
