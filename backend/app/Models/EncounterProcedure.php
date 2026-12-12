<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProcedureStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EncounterProcedure extends Model
{
    use HasFactory;

    protected $fillable = [
        'encounter_id', 'code', 'coding_system', 'name', 'description',
        'performed_at', 'performed_by', 'status',
    ];

    protected function casts(): array
    {
        return [
            'performed_at' => 'datetime',
            'status' => ProcedureStatus::class,
        ];
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
