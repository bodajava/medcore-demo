<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Events\Accounting\JournalPosted;
use App\Exceptions\Accounting\UnbalancedJournalEntryException;
use App\Models\Account;
use App\Models\Branch;
use App\Models\Company;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AccountingAutoPostService
{
    /**
     * Post a system-generated journal entry (e.g. payment received).
     *
     * Lines are given as ['account_code' => code, 'debit' => string, 'credit' => string].
     * If any account code is missing or inactive for the company, null is returned and
     * the caller may record an audit skip.
     */
    public function post(
        Company $company,
        ?Branch $branch,
        string $entryDate,
        string $description,
        string $referenceType,
        int $referenceId,
        array $lines,
        User $user,
        ?int $patientId = null,
    ): ?JournalEntry {
        $codes = array_map(fn (array $line): string => $line['account_code'], $lines);
        $accounts = Account::query()
            ->where('company_id', $company->id)
            ->whereIn('code', $codes)
            ->where('is_active', true)
            ->pluck('id', 'code');

        if ($accounts->count() !== count($codes)) {
            return null;
        }

        $debits = array_sum(array_map(fn (array $line): float => (float) $line['debit'], $lines));
        $credits = array_sum(array_map(fn (array $line): float => (float) $line['credit'], $lines));

        if (abs($debits - $credits) > 0.009) {
            throw new UnbalancedJournalEntryException;
        }

        return DB::transaction(function () use ($company, $branch, $entryDate, $description, $referenceType, $referenceId, $lines, $accounts, $patientId, $user): JournalEntry {
            $number = 'JE-'.str_pad((string) ((int) JournalEntry::withTrashed()->max('id') + 1), 6, '0', STR_PAD_LEFT);

            $entry = JournalEntry::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $company->id,
                'branch_id' => $branch?->id,
                'entry_number' => $number,
                'entry_date' => $entryDate,
                'description' => $description,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'status' => 'posted',
                'posted_at' => now(),
                'posted_by' => $user->id,
                'created_by' => $user->id,
            ]);

            foreach ($lines as $line) {
                $accountId = $accounts[$line['account_code']];
                $debit = $line['debit'] > 0 ? $line['debit'] : 0;
                $credit = $line['credit'] > 0 ? $line['credit'] : 0;

                JournalLine::query()->create([
                    'journal_entry_id' => $entry->id,
                    'account_id' => $accountId,
                    'description' => $description,
                    'debit' => $debit,
                    'credit' => $credit,
                    'patient_id' => $patientId,
                ]);
            }

            $entry = $entry->fresh();

            event(new JournalPosted($entry, $user));

            return $entry;
        });
    }
}
