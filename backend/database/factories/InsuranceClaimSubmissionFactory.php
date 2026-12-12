<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SubmissionChannel;
use App\Models\InsuranceClaim;
use App\Models\InsuranceClaimSubmission;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class InsuranceClaimSubmissionFactory extends Factory
{
    protected $model = InsuranceClaimSubmission::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'insurance_claim_id' => InsuranceClaim::factory(),
            'attempt_number' => 1,
            'submitted_at' => now(),
            'submitted_by' => null,
            'submission_channel' => SubmissionChannel::Manual,
            'payload_checksum' => Str::random(64),
            'document_path' => null,
            'response_status' => null,
            'response_code' => null,
            'response_received_at' => null,
        ];
    }
}
