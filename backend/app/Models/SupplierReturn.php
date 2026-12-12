<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SupplierReturnStatus;
use Database\Factories\SupplierReturnFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class SupplierReturn extends Model
{
    /** @use HasFactory<SupplierReturnFactory> */
    use HasFactory;

    protected $fillable = [
        'uuid', 'company_id', 'branch_id', 'supplier_id', 'warehouse_id', 'goods_receipt_id',
        'return_number', 'status', 'reason', 'total_amount', 'created_by', 'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'status' => SupplierReturnStatus::class,
            'total_amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SupplierReturn $return) {
            if ($return->uuid === null) {
                $return->uuid = (string) Str::uuid();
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

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SupplierReturnLine::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
