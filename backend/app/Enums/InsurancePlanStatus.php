<?php

declare(strict_types=1);

namespace App\Enums;

enum InsurancePlanStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Expired = 'expired';
}
