<?php

declare(strict_types=1);

namespace App\Enums;

enum InsuranceClaimStatus: string
{
    case Draft = 'draft';
    case Ready = 'ready';
    case Submitted = 'submitted';
    case Acknowledged = 'acknowledged';
    case UnderReview = 'under_review';
    case Accepted = 'accepted';
    case PartiallyAccepted = 'partially_accepted';
    case Denied = 'denied';
    case ResubmissionRequired = 'resubmission_required';
    case Resubmitted = 'resubmitted';
    case Paid = 'paid';
    case PartiallyPaid = 'partially_paid';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    // Legacy statuses (Phase 2-B billing flow). Kept for backward
    // compatibility with existing claims and the legacy billing endpoints.
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function isLegacy(): bool
    {
        return in_array($this, [self::Approved, self::Rejected], true);
    }
}
