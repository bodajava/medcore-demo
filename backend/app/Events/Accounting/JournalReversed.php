<?php

declare(strict_types=1);

namespace App\Events\Accounting;

use App\Models\JournalEntry;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

class JournalReversed
{
    use Dispatchable;

    public function __construct(
        public readonly JournalEntry $journalEntry,
        public readonly User $user,
    ) {}
}
