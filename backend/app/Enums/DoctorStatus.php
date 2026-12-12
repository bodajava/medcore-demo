<?php

declare(strict_types=1);

namespace App\Enums;

enum DoctorStatus: string
{
    case Available = 'available';
    case Busy = 'busy';
    case OffDuty = 'off-duty';
    case OnLeave = 'on-leave';
}
