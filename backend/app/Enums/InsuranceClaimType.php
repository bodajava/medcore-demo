<?php

declare(strict_types=1);

namespace App\Enums;

enum InsuranceClaimType: string
{
    case Professional = 'professional';
    case Institutional = 'institutional';
    case Pharmacy = 'pharmacy';
}
