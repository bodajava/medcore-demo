<?php

declare(strict_types=1);

namespace App\Enums;

enum AppointmentType: string
{
    case Consultation = 'consultation';
    case FollowUp = 'follow-up';
    case Emergency = 'emergency';
    case Telemedicine = 'telemedicine';
    case Lab = 'lab';
    case Imaging = 'imaging';
}
