<?php

declare(strict_types=1);

namespace App\Enums;

enum LabItemStatus: string
{
    case Pending = 'pending';
    case Collected = 'collected';
    case Processing = 'processing';
    case Resulted = 'resulted';
    case Verified = 'verified';
}
