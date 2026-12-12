<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Events\Billing\PaymentRefunded;
use App\Exceptions\Billing\InvalidPaymentRefundException;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RefundPaymentAction
{
    public function execute(Payment $payment, User $user, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $user, $reason): Payment {
            /** @var Payment $locked */
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== PaymentStatus::Completed) {
                throw new InvalidPaymentRefundException('Only completed payments can be refunded.');
            }

            /** @var Invoice $invoice */
            $invoice = Invoice::query()->whereKey($locked->invoice_id)->lockForUpdate()->firstOrFail();

            $amount = (float) $locked->amount;
            $newPaid = round((float) $invoice->paid_amount - $amount, 2);
            $newBalance = round((float) $invoice->balance_amount + $amount, 2);

            $invoice->update([
                'paid_amount' => (string) $newPaid,
                'balance_amount' => (string) $newBalance,
                'status' => $newPaid <= 0.009
                    ? (in_array($invoice->status, [InvoiceStatus::Paid, InvoiceStatus::PartiallyPaid], true)
                        ? InvoiceStatus::Issued
                        : $invoice->status)
                    : InvoiceStatus::PartiallyPaid,
            ]);

            $locked->update([
                'status' => PaymentStatus::Refunded,
                'notes' => $reason,
            ]);

            event(new PaymentRefunded($locked->fresh(), $user, $reason));

            return $locked->fresh();
        });
    }
}
