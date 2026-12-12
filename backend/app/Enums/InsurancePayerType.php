<?php

declare(strict_types=1);

namespace App\Enums;

enum InsurancePayerType: string
{
    case Private = 'private';
    case Government = 'government';
    case Corporate = 'corporate';
    case SelfFunded = 'self_funded';
}
