<?php

declare(strict_types=1);

namespace App\Enums;

enum InsurancePlanType: string
{
    case Hmo = 'hmo';
    case Ppo = 'ppo';
    case Epo = 'epo';
    case Pos = 'pos';
    case Government = 'government';
    case Corporate = 'corporate';
}
