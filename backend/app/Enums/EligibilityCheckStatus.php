<?php

declare(strict_types=1);

namespace App\Enums;

enum EligibilityCheckStatus: string
{
    case Eligible = 'eligible';
    case Ineligible = 'ineligible';
    case Pending = 'pending';
    case Unknown = 'unknown';
}
