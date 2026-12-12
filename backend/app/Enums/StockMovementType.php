<?php

declare(strict_types=1);

namespace App\Enums;

enum StockMovementType: string
{
    case Receive = 'receive';
    case Dispense = 'dispense';
    case Adjust = 'adjust';
    case Return = 'return';
    case Expire = 'expire';
    case Transfer = 'transfer';
}
