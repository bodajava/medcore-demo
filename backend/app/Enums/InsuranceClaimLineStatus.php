<?php

declare(strict_types=1);

namespace App\Enums;

enum InsuranceClaimLineStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case PartiallyAccepted = 'partially_accepted';
    case Denied = 'denied';
    case Paid = 'paid';
}
