<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PrescriptionItem extends Model
{
    protected $appends = ['dispensed_quantity'];

    protected $fillable = [
        'prescription_id', 'medication_id', 'dose', 'route', 'frequency',
        'duration', 'quantity', 'instructions', 'substitution_allowed',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'substitution_allowed' => 'boolean',
        ];
    }

    public function getDispensedQuantityAttribute(): string
    {
        return (string) round((float) $this->dispensingItems()->sum('quantity_dispensed'), 3);
    }

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class);
    }

    public function medication(): BelongsTo
    {
        return $this->belongsTo(Medication::class);
    }

    public function dispensingItems(): HasMany
    {
        return $this->hasMany(DispensingItem::class);
    }
}
