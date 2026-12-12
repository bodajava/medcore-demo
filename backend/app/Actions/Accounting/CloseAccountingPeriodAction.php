<?php

declare(strict_types=1);

namespace App\Actions\Accounting;

use App\Enums\AccountingPeriodStatus;
use App\Events\Accounting\AccountingPeriodClosed;
use App\Exceptions\Accounting\InvalidJournalEntryTransitionException;
use App\Models\AccountingPeriod;
use App\Models\User;

class CloseAccountingPeriodAction
{
    public function execute(AccountingPeriod $period, User $user): AccountingPeriod
    {
        if ($period->status !== AccountingPeriodStatus::Open) {
            throw new InvalidJournalEntryTransitionException('Only open accounting periods can be closed.');
        }

        $period->update([
            'status' => AccountingPeriodStatus::Closed,
            'closed_at' => now(),
            'closed_by' => $user->id,
        ]);

        event(new AccountingPeriodClosed($period->fresh(), $user));

        return $period->fresh();
    }
}
