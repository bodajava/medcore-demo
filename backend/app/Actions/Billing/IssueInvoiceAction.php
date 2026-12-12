<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Enums\InvoiceStatus;
use App\Events\Billing\InvoiceIssued;
use App\Exceptions\Billing\InvalidInvoiceTransitionException;
use App\Models\Invoice;
use App\Models\User;

class IssueInvoiceAction
{
    public function execute(Invoice $invoice, User $user): Invoice
    {
        if ($invoice->status !== InvoiceStatus::Draft) {
            throw new InvalidInvoiceTransitionException('Only draft invoices can be issued.');
        }

        $invoice->update([
            'status' => InvoiceStatus::Issued,
            'issue_date' => $invoice->issue_date ?? now()->toDateString(),
            'issued_at' => now(),
        ]);

        event(new InvoiceIssued($invoice->fresh(), $user));

        return $invoice->fresh();
    }
}
