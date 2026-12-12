<?php

declare(strict_types=1);

namespace App\Enums;

enum LabResultFlag: string
{
    case Normal = 'normal';
    case High = 'high';
    case Low = 'low';
    case Critical = 'critical';
}
