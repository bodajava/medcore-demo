<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Bed extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'branch_id',
        'ward_id',
        'room_id',
        'uuid',
        'code',
        'label',
        'bed_type',
        'status',
        'current_admission_id',
        'notes',
    ];

    protected static function booted(): void
    {
        static::creating(function (Bed $bed) {
            if ($bed->uuid === null) {
                $bed->uuid = (string) Str::uuid();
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

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function currentAdmission(): BelongsTo
    {
        return $this->belongsTo(Admission::class, 'current_admission_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(BedAssignment::class);
    }
}
