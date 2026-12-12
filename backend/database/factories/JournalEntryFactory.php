<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\JournalEntryStatus;
use App\Models\Account;
use App\Models\Company;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class JournalEntryFactory extends Factory
{
    protected $model = JournalEntry::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'branch_id' => null,
            'entry_number' => 'JE-'.$this->faker->unique()->randomNumber(6),
            'entry_date' => now()->toDateString(),
            'description' => $this->faker->sentence(3),
            'reference_type' => null,
            'reference_id' => null,
            'status' => JournalEntryStatus::Draft,
            'posted_at' => null,
            'posted_by' => null,
            'created_by' => User::factory(),
            'reverses_entry_id' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (JournalEntry $entry): void {
            JournalLine::factory()->create([
                'journal_entry_id' => $entry->id,
                'account_id' => Account::factory()->create(['company_id' => $entry->company_id]),
                'debit' => '100.00',
                'credit' => '0.00',
            ]);
            JournalLine::factory()->create([
                'journal_entry_id' => $entry->id,
                'account_id' => Account::factory()->create(['company_id' => $entry->company_id]),
                'debit' => '0.00',
                'credit' => '100.00',
            ]);
        });
    }

    public function posted(): static
    {
        return $this->state(fn (array $a) => [
            'status' => JournalEntryStatus::Posted,
            'posted_at' => now(),
            'posted_by' => User::factory(),
        ]);
    }
}
