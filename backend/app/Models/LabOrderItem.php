<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LabItemStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LabOrderItem extends Model
{
    protected $fillable = [
        'lab_order_id', 'lab_test_catalog_id', 'status', 'specimen_identifier',
        'collected_at', 'received_at', 'resulted_at', 'verified_at', 'verified_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => LabItemStatus::class,
            'collected_at' => 'datetime',
            'received_at' => 'datetime',
            'resulted_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function labOrder(): BelongsTo
    {
        return $this->belongsTo(LabOrder::class);
    }

    public function catalog(): BelongsTo
    {
        return $this->belongsTo(LabTestCatalog::class, 'lab_test_catalog_id');
    }

    public function labTest(): BelongsTo
    {
        return $this->belongsTo(LabTestCatalog::class, 'lab_test_catalog_id');
    }

    public function results(): HasMany
    {
        return $this->hasMany(LabResult::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
