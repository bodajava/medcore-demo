<?php

declare(strict_types=1);

namespace App\Actions\Insurance;

use App\Enums\InsuranceClaimStatus;
use App\Models\InsuranceClaim;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Insurance\InsuranceClaimStateMachine;
use Illuminate\Support\Facades\DB;

class AcknowledgeInsuranceClaimAction
{
    public function __construct(
        private readonly InsuranceClaimStateMachine $machine,
        private readonly AuditService $audit,
    ) {}

    public function execute(InsuranceClaim $claim, User $user): InsuranceClaim
    {
        return DB::transaction(function () use ($claim, $user): InsuranceClaim {
            /** @var InsuranceClaim $locked */
            $locked = InsuranceClaim::query()->whereKey($claim->id)->lockForUpdate()->firstOrFail();

            $this->machine->assert($locked->status, InsuranceClaimStatus::Acknowledged);

            $locked->update([
                'status' => InsuranceClaimStatus::Acknowledged,
                'updated_by' => $user->id,
            ]);

            $latest = $locked->submissions()->latest('id')->first();
            if ($latest !== null) {
                $latest->update([
                    'response_status' => 'acknowledged',
                    'response_received_at' => now(),
                ]);
            }

            $this->machine->assert(InsuranceClaimStatus::Acknowledged, InsuranceClaimStatus::UnderReview);

            $locked->update([
                'status' => InsuranceClaimStatus::UnderReview,
                'updated_by' => $user->id,
            ]);

            $this->audit->record(
                $user,
                'claim.acknowledged',
                'insurance_claim',
                $locked->id,
                $locked->uuid,
                ['claim_number' => $locked->claim_number],
            );

            return $locked->fresh();
        });
    }
}
