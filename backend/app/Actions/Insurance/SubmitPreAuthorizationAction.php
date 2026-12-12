<?php

declare(strict_types=1);

namespace App\Actions\Insurance;

use App\Contracts\Insurance\InsuranceGatewayContract;
use App\Enums\PreAuthorizationStatus;
use App\Models\InsurancePreAuthorization;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Insurance\PreAuthorizationStateMachine;

class SubmitPreAuthorizationAction
{
    public function __construct(
        private readonly PreAuthorizationStateMachine $machine,
        private readonly InsuranceGatewayContract $gateway,
        private readonly AuditService $audit,
    ) {}

    public function execute(InsurancePreAuthorization $preAuthorization, User $user): InsurancePreAuthorization
    {
        $this->machine->assert(PreAuthorizationStatus::Draft, PreAuthorizationStatus::Submitted);

        $preAuthorization->update(['status' => PreAuthorizationStatus::Submitted]);

        $result = $this->gateway->submitPreAuthorization($preAuthorization);

        if ($result->status !== 'received') {
            throw new \RuntimeException('Manual gateway must acknowledge pre-authorization receipt.');
        }

        $this->machine->assert(PreAuthorizationStatus::Submitted, PreAuthorizationStatus::Pending);

        $preAuthorization->update(['status' => PreAuthorizationStatus::Pending]);

        $this->audit->record(
            $user,
            'preauthorization.submitted',
            'insurance_pre_authorization',
            $preAuthorization->id,
            $preAuthorization->uuid,
            ['pre_authorization_number' => $preAuthorization->pre_authorization_number],
        );

        return $preAuthorization->fresh();
    }
}
