<?php

declare(strict_types=1);

namespace App\Enums;

enum EncounterVitalsSource: string
{
    case Doctor = 'doctor';
    case Nurse = 'nurse';
    case Device = 'device';
}
