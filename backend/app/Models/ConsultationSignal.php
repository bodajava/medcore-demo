<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ConsultationSenderRole;
use App\Enums\ConsultationSignalType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsultationSignal extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'company_id', 'consultation_id', 'sender_user_id', 'sender_role', 'type', 'payload', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'sender_role' => ConsultationSenderRole::class,
            'type' => ConsultationSignalType::class,
            'payload' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ConsultationSignal $signal) {
            $signal->created_at ??= now();
        });
    }

    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }

    public function senderUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }
}
