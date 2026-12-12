<?php

declare(strict_types=1);

namespace App\Services\Insurance;

use App\Enums\InsuranceClaimStatus;
use App\Exceptions\Insurance\InvalidClaimTransitionException;

/**
 * Explicit insurance claim state machine.
 *
 * Transitions:
 *   draft -> ready | cancelled
 *   ready -> submitted | cancelled
 *   submitted -> acknowledged
 *   acknowledged -> under_review
 *   under_review -> accepted | partially_accepted | denied | resubmission_required
 *   denied | partially_accepted -> resubmission_required
 *   resubmission_required -> resubmitted
 *   accepted | partially_accepted -> paid | partially_paid
 *   partially_paid -> paid
 *   paid -> closed
 *   draft | ready -> cancelled
 *
 * Terminal states: closed, cancelled. Legacy states (approved/rejected)
 * from the Phase 2-B billing flow are not part of this machine.
 */
final class InsuranceClaimStateMachine
{
    private const TRANSITIONS = [
        InsuranceClaimStatus::Draft->value => [
            InsuranceClaimStatus::Ready->value,
            InsuranceClaimStatus::Cancelled->value,
        ],
        InsuranceClaimStatus::Ready->value => [
            InsuranceClaimStatus::Submitted->value,
            InsuranceClaimStatus::Cancelled->value,
        ],
        InsuranceClaimStatus::Submitted->value => [
            InsuranceClaimStatus::Acknowledged->value,
        ],
        InsuranceClaimStatus::Acknowledged->value => [
            InsuranceClaimStatus::UnderReview->value,
        ],
        InsuranceClaimStatus::UnderReview->value => [
            InsuranceClaimStatus::Accepted->value,
            InsuranceClaimStatus::PartiallyAccepted->value,
            InsuranceClaimStatus::Denied->value,
            InsuranceClaimStatus::ResubmissionRequired->value,
        ],
        InsuranceClaimStatus::Denied->value => [
            InsuranceClaimStatus::ResubmissionRequired->value,
        ],
        InsuranceClaimStatus::PartiallyAccepted->value => [
            InsuranceClaimStatus::ResubmissionRequired->value,
            InsuranceClaimStatus::PartiallyPaid->value,
        ],
        InsuranceClaimStatus::ResubmissionRequired->value => [
            InsuranceClaimStatus::Resubmitted->value,
        ],
        InsuranceClaimStatus::Accepted->value => [
            InsuranceClaimStatus::Paid->value,
            InsuranceClaimStatus::PartiallyPaid->value,
        ],
        InsuranceClaimStatus::PartiallyPaid->value => [
            InsuranceClaimStatus::Paid->value,
            InsuranceClaimStatus::PartiallyPaid->value,
        ],
        InsuranceClaimStatus::Paid->value => [
            InsuranceClaimStatus::Closed->value,
        ],
        InsuranceClaimStatus::Resubmitted->value => [],
        InsuranceClaimStatus::Closed->value => [],
        InsuranceClaimStatus::Cancelled->value => [],
    ];

    public function can(InsuranceClaimStatus $from, InsuranceClaimStatus $to): bool
    {
        return in_array($to->value, self::TRANSITIONS[$from->value] ?? [], true);
    }

    public function assert(InsuranceClaimStatus $from, InsuranceClaimStatus $to): void
    {
        if (! $this->can($from, $to)) {
            throw new InvalidClaimTransitionException(
                sprintf('Insurance claim cannot transition from %s to %s.', $from->value, $to->value),
            );
        }
    }
}
