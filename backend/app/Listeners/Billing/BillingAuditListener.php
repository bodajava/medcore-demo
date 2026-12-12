<?php

declare(strict_types=1);

namespace App\Listeners\Billing;

use App\Events\Billing\InvoiceCancelled;
use App\Events\Billing\InvoiceIssued;
use App\Events\Billing\PaymentCompleted;
use App\Events\Billing\PaymentRefunded;
use App\Services\Audit\AuditService;

class BillingAuditListener
{
    public function __construct(private readonly AuditService $audit) {}

    public function onInvoiceIssued(InvoiceIssued $event): void
    {
        $this->audit->record(
            $event->user,
            'invoice.issued',
            'invoice',
            $event->invoice->id,
            $event->invoice->uuid,
            ['invoice_number' => $event->invoice->invoice_number],
        );
    }

    public function onInvoiceCancelled(InvoiceCancelled $event): void
    {
        $this->audit->record(
            $event->user,
            'invoice.cancelled',
            'invoice',
            $event->invoice->id,
            $event->invoice->uuid,
            ['invoice_number' => $event->invoice->invoice_number],
        );
    }

    public function onPaymentCompleted(PaymentCompleted $event): void
    {
        $this->audit->record(
            $event->user,
            'payment.completed',
            'payment',
            $event->payment->id,
            $event->payment->uuid,
            ['payment_number' => $event->payment->payment_number, 'invoice_uuid' => $event->payment->invoice->uuid],
        );
    }

    public function onPaymentRefunded(PaymentRefunded $event): void
    {
        $this->audit->record(
            $event->user,
            'payment.refunded',
            'payment',
            $event->payment->id,
            $event->payment->uuid,
            ['payment_number' => $event->payment->payment_number, 'invoice_uuid' => $event->payment->invoice->uuid],
        );
    }
}
