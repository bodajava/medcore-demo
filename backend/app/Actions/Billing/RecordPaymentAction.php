<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Events\Billing\PaymentCompleted;
use App\Exceptions\Billing\NonPositiveAmountException;
use App\Exceptions\Billing\OverpaymentException;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Services\DocumentNumberService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RecordPaymentAction
{
    public function __construct(private readonly DocumentNumberService $numbers) {}

    public function execute(
        Invoice $invoice,
        string $method,
        string|float $amount,
        User $user,
        ?string $paidAt = null,
        ?string $reference = null,
        ?string $notes = null,
    ): Payment {
        $amount = round((float) $amount, 2);

        if ($amount <= 0) {
            throw new NonPositiveAmountException('Payment amount must be greater than zero.');
        }

        return DB::transaction(function () use ($invoice, $method, $amount, $user, $paidAt, $reference, $notes): Payment {
            /** @var Invoice $locked */
            $locked = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            $remaining = round((float) $locked->balance_amount, 2);

            if ($amount > $remaining + 0.009) {
                throw new OverpaymentException('Payment exceeds the outstanding balance.');
            }

            $payment = Payment::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $locked->company_id,
                'branch_id' => $locked->branch_id,
                'invoice_id' => $locked->id,
                'payment_number' => $this->numbers->generate('PAY', 'payments'),
                'amount' => (string) $amount,
                'method' => PaymentMethod::from($method),
                'status' => PaymentStatus::Completed,
                'paid_at' => $paidAt ?? now(),
                'reference' => $reference,
                'received_by' => $user->id,
                'notes' => $notes,
            ]);

            $newPaid = round((float) $locked->paid_amount + $amount, 2);
            $newBalance = round($remaining - $amount, 2);

            $status = $newBalance <= 0.009
                ? InvoiceStatus::Paid
                : ($newPaid > 0 ? InvoiceStatus::PartiallyPaid : InvoiceStatus::Issued);

            $locked->update([
                'paid_amount' => (string) $newPaid,
                'balance_amount' => (string) $newBalance,
                'status' => $status,
            ]);

            event(new PaymentCompleted($payment->fresh(), $user));

            return $payment->fresh();
        });
    }
}
