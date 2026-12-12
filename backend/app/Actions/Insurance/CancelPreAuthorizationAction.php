<?php

declare(strict_types=1);

namespace App\Actions\Insurance;

use App\Enums\PreAuthorizationStatus;
use App\Models\InsurancePreAuthorization;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Insurance\PreAuthorizationStateMachine;

class CancelPreAuthorizationAction
{
    public function __construct(
        private readonly PreAuthorizationStateMachine $machine,
        private readonly AuditService $audit,
    ) {}

    public function execute(InsurancePreAuthorization $preAuthorization, ?User $user = null): InsurancePreAuthorization
    {
        $this->machine->assert($preAuthorization->status, PreAuthorizationStatus::Cancelled);

        $preAuthorization->update(['status' => PreAuthorizationStatus::Cancelled]);

        $this->audit->record(
            $user,
            'preauthorization.cancelled',
            'insurance_pre_authorization',
            $preAuthorization->id,
            $preAuthorization->uuid,
            ['pre_authorization_number' => $preAuthorization->pre_authorization_number],
        );

        return $preAuthorization->fresh();
    }
}
