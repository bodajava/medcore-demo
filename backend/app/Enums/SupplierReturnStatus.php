<?php

declare(strict_types=1);

namespace App\Enums;

enum SupplierReturnStatus: string
{
    case Draft = 'draft';
    case Approved = 'approved';
    case Shipped = 'shipped';
    case Credited = 'credited';
    case Closed = 'closed';
    case Cancelled = 'cancelled';
}
