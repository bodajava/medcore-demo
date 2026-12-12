<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DispensingItem extends Model
{
    protected $fillable = [
        'dispensing_id', 'prescription_item_id', 'medication_batch_id', 'quantity_dispensed',
    ];

    protected function casts(): array
    {
        return [
            'quantity_dispensed' => 'decimal:3',
        ];
    }

    public function dispensing(): BelongsTo
    {
        return $this->belongsTo(Dispensing::class);
    }

    public function prescriptionItem(): BelongsTo
    {
        return $this->belongsTo(PrescriptionItem::class);
    }

    public function medicationBatch(): BelongsTo
    {
        return $this->belongsTo(MedicationBatch::class);
    }
}
