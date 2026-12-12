<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ConsultationSenderRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ConsultationMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid', 'company_id', 'consultation_id', 'sender_user_id', 'sender_role', 'body',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'sender_role' => ConsultationSenderRole::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ConsultationMessage $message) {
            if ($message->uuid === null) {
                $message->uuid = (string) Str::uuid();
            }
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
