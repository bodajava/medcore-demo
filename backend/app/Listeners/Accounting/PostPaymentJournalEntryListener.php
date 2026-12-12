<?php

declare(strict_types=1);

namespace App\Listeners\Accounting;

use App\Events\Billing\PaymentCompleted;
use App\Services\Accounting\AccountingAutoPostService;
use App\Services\Audit\AuditService;

class PostPaymentJournalEntryListener
{
    private const CASH_ACCOUNT_CODE = '1000';

    private const AR_ACCOUNT_CODE = '1100';

    public function __construct(
        private readonly AccountingAutoPostService $posting,
        private readonly AuditService $audit,
    ) {}

    public function handle(PaymentCompleted $event): void
    {
        try {
            $entry = $this->posting->post(
                $event->payment->company,
                $event->payment->branch,
                $event->payment->paid_at->toDateString(),
                'Payment received',
                'payment',
                $event->payment->id,
                [
                    ['account_code' => self::CASH_ACCOUNT_CODE, 'debit' => (string) $event->payment->amount, 'credit' => '0'],
                    ['account_code' => self::AR_ACCOUNT_CODE, 'debit' => '0', 'credit' => (string) $event->payment->amount],
                ],
                $event->user,
                $event->payment->invoice->patient_id,
            );

            if ($entry === null) {
                $this->audit->record($event->user, 'accounting.auto_post_skipped', 'payment', $event->payment->id, $event->payment->uuid, ['reason' => 'accounts_missing']);
            }
        } catch (\Throwable $e) {
            $this->audit->record($event->user, 'accounting.auto_post_failed', 'payment', $event->payment->id, $event->payment->uuid, ['reason' => 'exception']);
        }
    }
}
