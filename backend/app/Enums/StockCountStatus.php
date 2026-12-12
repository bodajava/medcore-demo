<?php

declare(strict_types=1);

namespace App\Enums;

enum StockCountStatus: string
{
    case Draft = 'draft';
    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Posted = 'posted';
    case Cancelled = 'cancelled';
}
