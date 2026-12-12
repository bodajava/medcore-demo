<?php

declare(strict_types=1);

namespace App\Events\Accounting;

use App\Models\AccountingPeriod;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

class AccountingPeriodLocked
{
    use Dispatchable;

    public function __construct(
        public readonly AccountingPeriod $period,
        public readonly User $user,
    ) {}
}
