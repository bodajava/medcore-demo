<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StockCountStatus;
use App\Enums\StockCountType;
use Database\Factories\StockCountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class StockCount extends Model
{
    /** @use HasFactory<StockCountFactory> */
    use HasFactory;

    protected $fillable = [
        'uuid', 'company_id', 'branch_id', 'warehouse_id', 'count_number',
        'type', 'status', 'started_at', 'completed_at', 'approved_by', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'type' => StockCountType::class,
            'status' => StockCountStatus::class,
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (StockCount $count) {
            if ($count->uuid === null) {
                $count->uuid = (string) Str::uuid();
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

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(StockCountLine::class);
    }
}
