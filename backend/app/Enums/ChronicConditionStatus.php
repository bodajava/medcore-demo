<?php

declare(strict_types=1);

namespace App\Enums;

enum ChronicConditionStatus: string
{
    case Active = 'active';
    case Controlled = 'controlled';
    case Resolved = 'resolved';
}
