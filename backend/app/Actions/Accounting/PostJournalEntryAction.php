<?php

declare(strict_types=1);

namespace App\Actions\Accounting;

use App\Enums\JournalEntryStatus;
use App\Events\Accounting\JournalPosted;
use App\Exceptions\Accounting\InvalidJournalEntryTransitionException;
use App\Models\JournalEntry;
use App\Models\User;
use App\Services\Accounting\AccountingPeriodGuard;

class PostJournalEntryAction
{
    public function __construct(private readonly AccountingPeriodGuard $periodGuard) {}

    public function execute(JournalEntry $entry, User $user): JournalEntry
    {
        if ($entry->status !== JournalEntryStatus::Draft) {
            throw new InvalidJournalEntryTransitionException('Only draft journal entries can be posted.');
        }

        $this->periodGuard->assertDatePostable($entry->company, $entry->entry_date->toDateString());

        $entry->update([
            'status' => JournalEntryStatus::Posted,
            'posted_at' => now(),
            'posted_by' => $user->id,
        ]);

        event(new JournalPosted($entry->fresh(), $user));

        return $entry->fresh();
    }
}
