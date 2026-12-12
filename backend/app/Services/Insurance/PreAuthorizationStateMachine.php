<?php

declare(strict_types=1);

namespace App\Services\Insurance;

use App\Enums\PreAuthorizationStatus;
use App\Exceptions\Insurance\InvalidPreAuthorizationTransitionException;

/**
 * Explicit pre-authorization state machine.
 *
 * Transitions:
 *   draft -> submitted -> pending
 *   pending -> approved | partially_approved | denied
 *   approved | partially_approved -> expired
 *   draft | submitted | pending -> cancelled
 */
final class PreAuthorizationStateMachine
{
    private const TRANSITIONS = [
        PreAuthorizationStatus::Draft->value => [
            PreAuthorizationStatus::Submitted->value,
            PreAuthorizationStatus::Cancelled->value,
        ],
        PreAuthorizationStatus::Submitted->value => [
            PreAuthorizationStatus::Pending->value,
            PreAuthorizationStatus::Cancelled->value,
        ],
        PreAuthorizationStatus::Pending->value => [
            PreAuthorizationStatus::Approved->value,
            PreAuthorizationStatus::PartiallyApproved->value,
            PreAuthorizationStatus::Denied->value,
            PreAuthorizationStatus::Cancelled->value,
        ],
        PreAuthorizationStatus::Approved->value => [
            PreAuthorizationStatus::Expired->value,
        ],
        PreAuthorizationStatus::PartiallyApproved->value => [
            PreAuthorizationStatus::Expired->value,
        ],
        PreAuthorizationStatus::Denied->value => [],
        PreAuthorizationStatus::Expired->value => [],
        PreAuthorizationStatus::Cancelled->value => [],
    ];

    public function can(PreAuthorizationStatus $from, PreAuthorizationStatus $to): bool
    {
        return in_array($to->value, self::TRANSITIONS[$from->value] ?? [], true);
    }

    public function assert(PreAuthorizationStatus $from, PreAuthorizationStatus $to): void
    {
        if (! $this->can($from, $to)) {
            throw new InvalidPreAuthorizationTransitionException(
                sprintf('Pre-authorization cannot transition from %s to %s.', $from->value, $to->value),
            );
        }
    }
}
