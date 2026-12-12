<?php

declare(strict_types=1);

namespace App\Enums;

enum SupplierInvoiceStatus: string
{
    case Draft = 'draft';
    case PendingMatch = 'pending_match';
    case Matched = 'matched';
    case Approved = 'approved';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case Disputed = 'disputed';
    case Cancelled = 'cancelled';
}
