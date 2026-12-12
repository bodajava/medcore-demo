<?php

declare(strict_types=1);

namespace App\Enums;

enum RemittanceStatus: string
{
    case Received = 'received';
    case PartiallyApplied = 'partially_applied';
    case Applied = 'applied';
    case Reversed = 'reversed';
}
