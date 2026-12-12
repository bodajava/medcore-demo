<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AllergySeverity;
use App\Enums\AllergyStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PatientAllergy extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id', 'patient_id', 'substance', 'reaction', 'severity',
        'status', 'onset_date', 'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'severity' => AllergySeverity::class,
            'status' => AllergyStatus::class,
            'onset_date' => 'date',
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
