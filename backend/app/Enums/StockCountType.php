<?php

declare(strict_types=1);

namespace App\Enums;

enum StockCountType: string
{
    case Full = 'full';
    case Cycle = 'cycle';
    case Spot = 'spot';
}
