<?php

declare(strict_types=1);

namespace App\Enums;

enum ConsultationStatus: string
{
    case Waiting = 'waiting';
    case Active = 'active';
    case Ended = 'ended';
}
