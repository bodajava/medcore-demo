<?php

declare(strict_types=1);

namespace App\Listeners\Accounting;

use App\Events\Accounting\AccountingPeriodClosed;
use App\Events\Accounting\AccountingPeriodLocked;
use App\Events\Accounting\JournalPosted;
use App\Events\Accounting\JournalReversed;
use App\Services\Audit\AuditService;

class AccountingAuditListener
{
    public function __construct(private readonly AuditService $audit) {}

    public function onJournalPosted(JournalPosted $event): void
    {
        $this->audit->record(
            $event->user,
            'journal.posted',
            'journal_entry',
            $event->journalEntry->id,
            $event->journalEntry->uuid,
            ['entry_number' => $event->journalEntry->entry_number],
        );
    }

    public function onJournalReversed(JournalReversed $event): void
    {
        $this->audit->record(
            $event->user,
            'journal.reversed',
            'journal_entry',
            $event->journalEntry->id,
            $event->journalEntry->uuid,
            ['entry_number' => $event->journalEntry->entry_number],
        );
    }

    public function onPeriodClosed(AccountingPeriodClosed $event): void
    {
        $this->audit->record(
            $event->user,
            'accounting.period_closed',
            'accounting_period',
            $event->period->id,
            $event->period->uuid,
            ['period_name' => $event->period->name],
        );
    }

    public function onPeriodLocked(AccountingPeriodLocked $event): void
    {
        $this->audit->record(
            $event->user,
            'accounting.period_locked',
            'accounting_period',
            $event->period->id,
            $event->period->uuid,
            ['period_name' => $event->period->name],
        );
    }
}
