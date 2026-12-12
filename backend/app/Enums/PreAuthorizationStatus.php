<?php

declare(strict_types=1);

namespace App\Enums;

enum PreAuthorizationStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Pending = 'pending';
    case Approved = 'approved';
    case PartiallyApproved = 'partially_approved';
    case Denied = 'denied';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
}
