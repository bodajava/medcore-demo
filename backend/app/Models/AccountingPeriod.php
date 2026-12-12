<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AccountingPeriodStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class AccountingPeriod extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid', 'company_id', 'name', 'starts_at', 'ends_at',
        'status', 'closed_at', 'closed_by',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'starts_at' => 'date',
            'ends_at' => 'date',
            'status' => AccountingPeriodStatus::class,
            'closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (AccountingPeriod $period) {
            if ($period->uuid === null) {
                $period->uuid = (string) Str::uuid();
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
