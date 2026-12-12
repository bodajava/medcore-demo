<?php

declare(strict_types=1);

namespace App\Enums;

enum DiagnosisType: string
{
    case Provisional = 'provisional';
    case Differential = 'differential';
    case Final = 'final';
}
