<?php

declare(strict_types=1);

namespace App\Enums;

enum ConsultationSignalType: string
{
    case Offer = 'offer';
    case Answer = 'answer';
    case Candidate = 'candidate';
    case End = 'end';
}
