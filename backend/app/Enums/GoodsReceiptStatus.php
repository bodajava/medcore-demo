<?php

declare(strict_types=1);

namespace App\Enums;

enum GoodsReceiptStatus: string
{
    case Draft = 'draft';
    case Inspected = 'inspected';
    case Accepted = 'accepted';
    case PartiallyAccepted = 'partially_accepted';
    case Rejected = 'rejected';
    case Posted = 'posted';
}
