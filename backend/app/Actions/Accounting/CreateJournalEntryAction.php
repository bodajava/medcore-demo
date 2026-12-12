<?php

declare(strict_types=1);

namespace App\Actions\Accounting;

use App\Enums\JournalEntryStatus;
use App\Exceptions\Accounting\UnbalancedJournalEntryException;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\User;
use App\Services\DocumentNumberService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateJournalEntryAction
{
    public function __construct(private readonly DocumentNumberService $numbers) {}

    /**
     * @param  array{
     *     company_id: int,
     *     branch_id?: int|null,
     *     entry_date: string,
     *     description: string,
     *     reference_type?: string|null,
     *     reference_id?: int|null,
     *     lines: non-empty-array<int, array{
     *         account_id: int,
     *         description?: string|null,
     *         debit?: string|float,
     *         credit?: string|float,
     *         patient_id?: int|null,
     *     }>
     * }  $data
     */
    public function execute(array $data, User $user): JournalEntry
    {
        if (count($data['lines']) === 0) {
            throw new UnbalancedJournalEntryException('A journal entry must contain at least one line.');
        }

        $debitTotal = 0.0;
        $creditTotal = 0.0;

        foreach ($data['lines'] as $line) {
            $debitTotal += (float) ($line['debit'] ?? 0);
            $creditTotal += (float) ($line['credit'] ?? 0);
        }

        if (abs($debitTotal - $creditTotal) > 0.009) {
            throw new UnbalancedJournalEntryException('Journal entry debits and credits must balance.');
        }

        return DB::transaction(function () use ($data, $user): JournalEntry {
            $entry = JournalEntry::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $data['company_id'],
                'branch_id' => $data['branch_id'] ?? null,
                'entry_number' => $this->numbers->generate('JE', 'journal_entries'),
                'entry_date' => $data['entry_date'],
                'description' => $data['description'],
                'reference_type' => $data['reference_type'] ?? null,
                'reference_id' => $data['reference_id'] ?? null,
                'status' => JournalEntryStatus::Draft,
                'created_by' => $user->id,
            ]);

            foreach ($data['lines'] as $line) {
                JournalLine::query()->create([
                    'journal_entry_id' => $entry->id,
                    'account_id' => $line['account_id'],
                    'description' => $line['description'] ?? $data['description'],
                    'debit' => (string) round((float) ($line['debit'] ?? 0), 2),
                    'credit' => (string) round((float) ($line['credit'] ?? 0), 2),
                    'patient_id' => $line['patient_id'] ?? null,
                ]);
            }

            return $entry->fresh();
        });
    }
}
