<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LabOrderPriority;
use App\Enums\LabOrderStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class LabOrder extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid', 'company_id', 'branch_id', 'patient_id', 'doctor_id',
        'appointment_id', 'order_number', 'priority', 'status',
        'clinical_notes', 'ordered_at', 'collected_at', 'completed_at', 'ordered_by',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'priority' => LabOrderPriority::class,
            'status' => LabOrderStatus::class,
            'ordered_at' => 'datetime',
            'collected_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (LabOrder $order) {
            if ($order->uuid === null) {
                $order->uuid = (string) Str::uuid();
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

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(LabOrderItem::class);
    }

    public function orderedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ordered_by');
    }
}
