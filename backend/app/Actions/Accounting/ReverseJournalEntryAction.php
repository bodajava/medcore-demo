<?php

declare(strict_types=1);

namespace App\Actions\Accounting;

use App\Enums\JournalEntryStatus;
use App\Events\Accounting\JournalReversed;
use App\Exceptions\Accounting\InvalidJournalEntryTransitionException;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\User;
use App\Services\Accounting\AccountingPeriodGuard;
use App\Services\DocumentNumberService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReverseJournalEntryAction
{
    public function __construct(
        private readonly DocumentNumberService $numbers,
        private readonly AccountingPeriodGuard $periodGuard,
    ) {}

    public function execute(JournalEntry $entry, User $user): JournalEntry
    {
        if ($entry->status !== JournalEntryStatus::Posted) {
            throw new InvalidJournalEntryTransitionException('Only posted journal entries can be reversed.');
        }

        $this->periodGuard->assertDatePostable($entry->company, $entry->entry_date->toDateString());

        return DB::transaction(function () use ($entry, $user): JournalEntry {
            $reversal = JournalEntry::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $entry->company_id,
                'branch_id' => $entry->branch_id,
                'entry_number' => $this->numbers->generate('JE', 'journal_entries'),
                'entry_date' => $entry->entry_date->toDateString(),
                'description' => 'Reversal of '.$entry->entry_number,
                'reference_type' => $entry->reference_type,
                'reference_id' => $entry->reference_id,
                'status' => JournalEntryStatus::Posted,
                'posted_at' => now(),
                'posted_by' => $user->id,
                'created_by' => $user->id,
                'reverses_entry_id' => $entry->id,
            ]);

            foreach ($entry->lines as $line) {
                JournalLine::query()->create([
                    'journal_entry_id' => $reversal->id,
                    'account_id' => $line->account_id,
                    'description' => $line->description,
                    'debit' => $line->credit,
                    'credit' => $line->debit,
                    'patient_id' => $line->patient_id,
                ]);
            }

            $entry->update(['status' => JournalEntryStatus::Reversed]);

            event(new JournalReversed($entry->fresh(), $user));

            return $reversal->fresh();
        });
    }
}
