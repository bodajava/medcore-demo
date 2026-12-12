<?php

declare(strict_types=1);

namespace App\Actions\Insurance;

use App\Enums\InsuranceClaimStatus;
use App\Models\InsuranceClaim;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Insurance\InsuranceClaimStateMachine;

class CloseInsuranceClaimAction
{
    public function __construct(
        private readonly InsuranceClaimStateMachine $machine,
        private readonly AuditService $audit,
    ) {}

    public function execute(InsuranceClaim $claim, User $user): InsuranceClaim
    {
        $this->machine->assert($claim->status, InsuranceClaimStatus::Closed);

        $claim->update([
            'status' => InsuranceClaimStatus::Closed,
            'closed_at' => now(),
            'updated_by' => $user->id,
        ]);

        $this->audit->record(
            $user,
            'claim.closed',
            'insurance_claim',
            $claim->id,
            $claim->uuid,
            ['claim_number' => $claim->claim_number],
        );

        return $claim->fresh();
    }
}
