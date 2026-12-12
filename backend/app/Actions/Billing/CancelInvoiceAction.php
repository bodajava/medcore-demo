<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Enums\InvoiceStatus;
use App\Events\Billing\InvoiceCancelled;
use App\Exceptions\Billing\InvalidInvoiceTransitionException;
use App\Models\Invoice;
use App\Models\User;

class CancelInvoiceAction
{
    public function execute(Invoice $invoice, User $user, string $reason): Invoice
    {
        if (! in_array($invoice->status, [InvoiceStatus::Draft, InvoiceStatus::Issued, InvoiceStatus::PartiallyPaid, InvoiceStatus::Overdue], true)) {
            throw new InvalidInvoiceTransitionException('Fully paid invoices cannot be cancelled. Refund all payments first.');
        }

        $invoice->update([
            'status' => InvoiceStatus::Cancelled,
            'cancelled_at' => now(),
            'cancellation_reason' => $reason,
        ]);

        event(new InvoiceCancelled($invoice->fresh(), $user, $reason));

        return $invoice->fresh();
    }
}
