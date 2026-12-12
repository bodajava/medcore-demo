<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LabResultFlag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabResult extends Model
{
    protected $fillable = [
        'lab_order_item_id', 'parameter', 'value', 'numeric_value',
        'unit', 'reference_low', 'reference_high', 'flag',
        'notes', 'entered_by', 'verified_by', 'verified_at',
        'is_amended', 'supersedes_result_id',
    ];

    protected function casts(): array
    {
        return [
            'numeric_value' => 'decimal:4',
            'reference_low' => 'decimal:4',
            'reference_high' => 'decimal:4',
            'flag' => LabResultFlag::class,
            'verified_at' => 'datetime',
            'is_amended' => 'boolean',
        ];
    }

    public function labOrderItem(): BelongsTo
    {
        return $this->belongsTo(LabOrderItem::class);
    }

    public function supersedes(): BelongsTo
    {
        return $this->belongsTo(self::class, 'supersedes_result_id');
    }

    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
