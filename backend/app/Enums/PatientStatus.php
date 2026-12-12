<?php

declare(strict_types=1);

namespace App\Enums;

enum PatientStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Critical = 'critical';
    case Deceased = 'deceased';
}
