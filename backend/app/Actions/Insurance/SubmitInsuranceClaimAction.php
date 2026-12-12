<?php

declare(strict_types=1);

namespace App\Actions\Insurance;

use App\Contracts\Insurance\InsuranceGatewayContract;
use App\Enums\InsuranceClaimStatus;
use App\Models\InsuranceClaim;
use App\Models\InsuranceClaimSubmission;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Insurance\ClaimPayloadService;
use App\Services\Insurance\InsuranceClaimStateMachine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SubmitInsuranceClaimAction
{
    public function __construct(
        private readonly InsuranceClaimStateMachine $machine,
        private readonly InsuranceGatewayContract $gateway,
        private readonly ClaimPayloadService $payloadService,
        private readonly AuditService $audit,
    ) {}

    public function execute(InsuranceClaim $claim, User $user): InsuranceClaim
    {
        return DB::transaction(function () use ($claim, $user): InsuranceClaim {
            /** @var InsuranceClaim $locked */
            $locked = InsuranceClaim::query()->whereKey($claim->id)->lockForUpdate()->firstOrFail();

            $this->machine->assert($locked->status, InsuranceClaimStatus::Submitted);

            $checksum = $this->payloadService->checksumFor($locked);
            $result = $this->gateway->submitClaim($locked, $checksum);

            $lastAttempt = (int) $locked->submissions()->max('attempt_number');

            InsuranceClaimSubmission::query()->create([
                'uuid' => (string) Str::uuid(),
                'insurance_claim_id' => $locked->id,
                'attempt_number' => $lastAttempt + 1,
                'submitted_at' => now(),
                'submitted_by' => $user->id,
                'submission_channel' => $result->channel,
                'payload_checksum' => $checksum,
                'document_path' => null,
                'response_status' => null,
                'response_code' => null,
                'response_received_at' => null,
            ]);

            $locked->update([
                'status' => InsuranceClaimStatus::Submitted,
                'submitted_at' => now(),
                'updated_by' => $user->id,
            ]);

            $this->audit->record(
                $user,
                'claim.submitted',
                'insurance_claim',
                $locked->id,
                $locked->uuid,
                ['claim_number' => $locked->claim_number, 'attempt_number' => $lastAttempt + 1],
            );

            return $locked->fresh();
        });
    }
}
