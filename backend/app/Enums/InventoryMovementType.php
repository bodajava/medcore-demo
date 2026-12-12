<?php

declare(strict_types=1);

namespace App\Enums;

enum InventoryMovementType: string
{
    case Receive = 'receive';
    case TransferIn = 'transfer_in';
    case TransferOut = 'transfer_out';
    case Issue = 'issue';
    case Adjust = 'adjust';
    case Count = 'count';
    case ReturnToSupplier = 'return_to_supplier';
    case Expire = 'expire';
}
