<?php

declare(strict_types=1);

namespace App\Enums;

enum RequisitionLineStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case PartiallyApproved = 'partially_approved';
    case Rejected = 'rejected';
}
