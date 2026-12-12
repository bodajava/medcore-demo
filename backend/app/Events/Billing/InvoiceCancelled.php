<?php

declare(strict_types=1);

namespace App\Events\Billing;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

class InvoiceCancelled
{
    use Dispatchable;

    public function __construct(
        public readonly Invoice $invoice,
        public readonly User $user,
        public readonly string $reason,
    ) {}
}
