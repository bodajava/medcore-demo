<?php

declare(strict_types=1);

namespace App\Actions\Insurance;

use App\Enums\PreAuthorizationStatus;
use App\Models\InsurancePreAuthorization;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Insurance\PreAuthorizationStateMachine;

class DecidePreAuthorizationAction
{
    public function __construct(
        private readonly PreAuthorizationStateMachine $machine,
        private readonly AuditService $audit,
    ) {}

    public function execute(InsurancePreAuthorization $preAuthorization, array $decision, User $user): InsurancePreAuthorization
    {
        $status = PreAuthorizationStatus::from($decision['decision']);

        if (! in_array($status, [PreAuthorizationStatus::Approved, PreAuthorizationStatus::PartiallyApproved, PreAuthorizationStatus::Denied], true)) {
            throw new \InvalidArgumentException('Decision must be approved, partially_approved or denied.');
        }

        $this->machine->assert($preAuthorization->status, $status);

        $preAuthorization->update([
            'status' => $status,
            'approved_amount' => in_array($status, [PreAuthorizationStatus::Approved, PreAuthorizationStatus::PartiallyApproved], true)
                ? ($decision['approved_amount'] ?? $preAuthorization->requested_amount)
                : null,
            'responded_at' => now(),
            'valid_from' => $decision['valid_from'] ?? now()->toDateString(),
            'valid_to' => $decision['valid_to'] ?? now()->addDays(30)->toDateString(),
            'denial_code' => $status === PreAuthorizationStatus::Denied ? ($decision['denial_code'] ?? null) : null,
            'denial_reason' => $status === PreAuthorizationStatus::Denied ? ($decision['denial_reason'] ?? null) : null,
        ]);

        $this->audit->record(
            $user,
            $status === PreAuthorizationStatus::Denied ? 'preauthorization.denied' : 'preauthorization.approved',
            'insurance_pre_authorization',
            $preAuthorization->id,
            $preAuthorization->uuid,
            [
                'pre_authorization_number' => $preAuthorization->pre_authorization_number,
                'status' => $status->value,
            ],
        );

        return $preAuthorization->fresh();
    }
}
