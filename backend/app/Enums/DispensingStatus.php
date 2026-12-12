<?php

declare(strict_types=1);

namespace App\Enums;

enum DispensingStatus: string
{
    case Partial = 'partial';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}
