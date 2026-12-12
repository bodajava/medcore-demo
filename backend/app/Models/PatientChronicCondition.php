<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ChronicConditionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PatientChronicCondition extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id', 'patient_id', 'code', 'coding_system', 'name',
        'diagnosed_on', 'status', 'notes', 'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'diagnosed_on' => 'date',
            'status' => ChronicConditionStatus::class,
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
