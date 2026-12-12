<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SubmissionChannel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class InsuranceClaimSubmission extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid', 'insurance_claim_id', 'attempt_number', 'submitted_at',
        'submitted_by', 'submission_channel', 'payload_checksum',
        'document_path', 'response_status', 'response_code',
        'response_received_at',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'attempt_number' => 'integer',
            'submitted_at' => 'datetime',
            'submission_channel' => SubmissionChannel::class,
            'response_received_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (InsuranceClaimSubmission $submission) {
            if ($submission->uuid === null) {
                $submission->uuid = (string) Str::uuid();
            }
        });
    }

    public function claim(): BelongsTo
    {
        return $this->belongsTo(InsuranceClaim::class, 'insurance_claim_id');
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }
}
