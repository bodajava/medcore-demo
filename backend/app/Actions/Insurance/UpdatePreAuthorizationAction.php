<?php

declare(strict_types=1);

namespace App\Actions\Insurance;

use App\Enums\PreAuthorizationStatus;
use App\Exceptions\Insurance\InvalidPreAuthorizationTransitionException;
use App\Models\InsurancePreAuthorization;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Insurance\PreAuthorizationStateMachine;

class UpdatePreAuthorizationAction
{
    public function __construct(
        private readonly PreAuthorizationStateMachine $machine,
        private readonly AuditService $audit,
    ) {}

    public function execute(InsurancePreAuthorization $preAuthorization, array $data, ?User $user = null): InsurancePreAuthorization
    {
        if ($preAuthorization->status !== PreAuthorizationStatus::Draft) {
            throw new InvalidPreAuthorizationTransitionException('Only draft pre-authorizations can be edited.');
        }

        $preAuthorization->update([
            'service_type' => $data['service_type'],
            'requested_amount' => $data['requested_amount'],
            'notes' => $data['notes'] ?? null,
        ]);

        $this->audit->record(
            $user,
            'preauthorization.updated',
            'insurance_pre_authorization',
            $preAuthorization->id,
            $preAuthorization->uuid,
            ['pre_authorization_number' => $preAuthorization->pre_authorization_number],
        );

        return $preAuthorization->fresh();
    }
}
