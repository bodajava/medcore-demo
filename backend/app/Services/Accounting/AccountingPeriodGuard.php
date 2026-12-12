<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Enums\AccountingPeriodStatus;
use App\Exceptions\Accounting\ClosedAccountingPeriodException;
use App\Models\AccountingPeriod;
use App\Models\Company;

class AccountingPeriodGuard
{
    /**
     * Posting into a closed or locked accounting period is forbidden.
     * If no period covers the date, posting is allowed (periods are optional).
     */
    public function assertDatePostable(Company $company, string $entryDate): void
    {
        $blockingPeriod = AccountingPeriod::query()
            ->where('company_id', $company->id)
            ->whereDate('starts_at', '<=', $entryDate)
            ->whereDate('ends_at', '>=', $entryDate)
            ->whereIn('status', [AccountingPeriodStatus::Closed, AccountingPeriodStatus::Locked])
            ->exists();

        if ($blockingPeriod) {
            throw new ClosedAccountingPeriodException('Cannot post journal entries into a closed accounting period.');
        }
    }
}
