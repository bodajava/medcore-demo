<?php

declare(strict_types=1);

namespace App\Enums;

enum EncounterType: string
{
    case Outpatient = 'outpatient';
    case Emergency = 'emergency';
    case Inpatient = 'inpatient';
    case Telemedicine = 'telemedicine';
    case FollowUp = 'follow_up';
}
