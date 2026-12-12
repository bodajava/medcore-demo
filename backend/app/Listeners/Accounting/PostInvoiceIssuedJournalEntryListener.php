<?php

declare(strict_types=1);

namespace App\Listeners\Accounting;

use App\Events\Billing\InvoiceIssued;
use App\Services\Accounting\AccountingAutoPostService;
use App\Services\Audit\AuditService;

class PostInvoiceIssuedJournalEntryListener
{
    private const AR_ACCOUNT_CODE = '1100';

    private const REVENUE_ACCOUNT_CODE = '4000';

    public function __construct(
        private readonly AccountingAutoPostService $posting,
        private readonly AuditService $audit,
    ) {}

    public function handle(InvoiceIssued $event): void
    {
        try {
            $entry = $this->posting->post(
                $event->invoice->company,
                $event->invoice->branch,
                $event->invoice->issue_date->toDateString(),
                'Invoice issued',
                'invoice',
                $event->invoice->id,
                [
                    ['account_code' => self::AR_ACCOUNT_CODE, 'debit' => (string) $event->invoice->total_amount, 'credit' => '0'],
                    ['account_code' => self::REVENUE_ACCOUNT_CODE, 'debit' => '0', 'credit' => (string) $event->invoice->total_amount],
                ],
                $event->user,
                $event->invoice->patient_id,
            );

            if ($entry === null) {
                $this->audit->record($event->user, 'accounting.auto_post_skipped', 'invoice', $event->invoice->id, $event->invoice->uuid, ['reason' => 'accounts_missing']);
            }
        } catch (\Throwable $e) {
            $this->audit->record($event->user, 'accounting.auto_post_failed', 'invoice', $event->invoice->id, $event->invoice->uuid, ['reason' => 'exception']);
        }
    }
}
