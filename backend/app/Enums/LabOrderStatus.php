<?php

declare(strict_types=1);

namespace App\Enums;

enum LabOrderStatus: string
{
    case Ordered = 'ordered';
    case Collected = 'collected';
    case Processing = 'processing';
    case Resulted = 'resulted';
    case Verified = 'verified';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}
