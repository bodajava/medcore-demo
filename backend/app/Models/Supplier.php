<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SupplierStatus;
use Database\Factories\SupplierFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Supplier extends Model
{
    /** @use HasFactory<SupplierFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid', 'company_id', 'code', 'name', 'name_ar', 'tax_number',
        'registration_number', 'email', 'phone', 'address', 'payment_terms_days',
        'currency', 'credit_limit', 'lead_time_days', 'rating', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'address' => 'json',
            'payment_terms_days' => 'integer',
            'credit_limit' => 'decimal:2',
            'lead_time_days' => 'integer',
            'rating' => 'integer',
            'status' => SupplierStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Supplier $supplier) {
            if ($supplier->uuid === null) {
                $supplier->uuid = (string) Str::uuid();
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(SupplierContact::class);
    }

    public function supplierItems(): HasMany
    {
        return $this->hasMany(SupplierItem::class);
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
