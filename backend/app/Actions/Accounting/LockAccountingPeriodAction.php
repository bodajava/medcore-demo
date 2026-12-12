<?php

declare(strict_types=1);

namespace App\Actions\Accounting;

use App\Enums\AccountingPeriodStatus;
use App\Events\Accounting\AccountingPeriodLocked;
use App\Exceptions\Accounting\InvalidJournalEntryTransitionException;
use App\Models\AccountingPeriod;
use App\Models\User;

class LockAccountingPeriodAction
{
    public function execute(AccountingPeriod $period, User $user): AccountingPeriod
    {
        if ($period->status !== AccountingPeriodStatus::Closed) {
            throw new InvalidJournalEntryTransitionException('Only closed accounting periods can be locked.');
        }

        $period->update(['status' => AccountingPeriodStatus::Locked]);

        event(new AccountingPeriodLocked($period->fresh(), $user));

        return $period->fresh();
    }
}
