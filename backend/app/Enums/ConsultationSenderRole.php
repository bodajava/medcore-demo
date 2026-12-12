<?php

declare(strict_types=1);

namespace App\Enums;

enum ConsultationSenderRole: string
{
    case Doctor = 'doctor';
    case Patient = 'patient';
}
