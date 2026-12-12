<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InsuranceClaimLineStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class InsuranceClaimLine extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid', 'insurance_claim_id', 'invoice_item_id',
        'encounter_diagnosis_id', 'encounter_procedure_id', 'service_code',
        'description', 'quantity', 'unit_price', 'claimed_amount',
        'approved_amount', 'denied_amount', 'patient_responsibility',
        'status', 'denial_code', 'denial_reason',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'claimed_amount' => 'decimal:2',
            'approved_amount' => 'decimal:2',
            'denied_amount' => 'decimal:2',
            'patient_responsibility' => 'decimal:2',
            'status' => InsuranceClaimLineStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (InsuranceClaimLine $line) {
            if ($line->uuid === null) {
                $line->uuid = (string) Str::uuid();
            }
        });
    }

    public function claim(): BelongsTo
    {
        return $this->belongsTo(InsuranceClaim::class, 'insurance_claim_id');
    }

    public function invoiceItem(): BelongsTo
    {
        return $this->belongsTo(InvoiceItem::class);
    }

    public function diagnosis(): BelongsTo
    {
        return $this->belongsTo(EncounterDiagnosis::class, 'encounter_diagnosis_id');
    }

    public function procedure(): BelongsTo
    {
        return $this->belongsTo(EncounterProcedure::class, 'encounter_procedure_id');
    }
}
