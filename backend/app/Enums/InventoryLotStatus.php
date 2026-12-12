<?php

declare(strict_types=1);

namespace App\Enums;

enum InventoryLotStatus: string
{
    case Available = 'available';
    case Quarantined = 'quarantined';
    case Expired = 'expired';
    case Depleted = 'depleted';
    case Recalled = 'recalled';
    case Blocked = 'blocked';
}
