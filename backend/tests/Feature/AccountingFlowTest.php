<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\RBAC\AssignRoleAction;
use App\Enums\MembershipStatus;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\JournalEntry;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Tenant\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountingFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Company $company;

    private Branch $branch;

    private function grantPermissions(array $codes): void
    {
        $role = Role::factory()->create(['company_id' => $this->company->id]);
        foreach ($codes as $code) {
            $role->permissions()->attach(Permission::factory()->create(compact('code')));
        }
        $membership = CompanyMembership::where('user_id', $this->user->id)->where('company_id', $this->company->id)->firstOrFail();
        (new AssignRoleAction)->execute($this->user, $membership, $role);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->company = Company::factory()->create();
        $this->branch = Branch::factory()->create([
            'company_id' => $this->company->id,
            'is_main' => true,
        ]);
        CompanyMembership::factory()->create([
            'user_id' => $this->user->id,
            'company_id' => $this->company->id,
            'status' => MembershipStatus::Active,
            'is_owner' => true,
        ]);

        $context = app(TenantContext::class);
        $context->setCompany($this->company);
        $context->setBranch($this->branch);

        $this->grantPermissions([
            'accounting.view', 'accounting.manage', 'accounting.post', 'accounting.reverse', 'accounting.period.close',
            'billing.view', 'billing.create', 'billing.update', 'payments.create',
        ]);

        $this->actingAs($this->user);
    }

    private function createAccount(string $code, string $type = 'asset'): string
    {
        return $this->postJson('/api/v1/accounting/accounts', [
            'code' => $code,
            'name' => 'Account '.$code,
            'type' => $type,
        ])->assertStatus(201)->json('data.uuid');
    }

    public function test_create_balanced_journal_entry_and_post(): void
    {
        $cash = $this->createAccount('1000', 'asset');
        $revenue = $this->createAccount('4000', 'revenue');

        $response = $this->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => now()->toDateString(),
            'description' => 'Opening entry',
            'lines' => [
                ['account_uuid' => $cash, 'debit' => 1000, 'credit' => 0],
                ['account_uuid' => $revenue, 'debit' => 0, 'credit' => 1000],
            ],
        ])->assertStatus(201)
            ->assertJsonPath('data.status', 'draft');

        $uuid = $response->json('data.uuid');

        $this->putJson("/api/v1/accounting/journal-entries/{$uuid}/post")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'posted');
    }

    public function test_unbalanced_journal_entry_is_rejected(): void
    {
        $cash = $this->createAccount('1000', 'asset');
        $revenue = $this->createAccount('4000', 'revenue');

        $this->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => now()->toDateString(),
            'description' => 'Broken entry',
            'lines' => [
                ['account_uuid' => $cash, 'debit' => 1000, 'credit' => 0],
                ['account_uuid' => $revenue, 'debit' => 0, 'credit' => 500],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('error.code', 'JOURNAL_UNBALANCED');
    }

    public function test_posting_twice_is_rejected(): void
    {
        $cash = $this->createAccount('1000', 'asset');
        $revenue = $this->createAccount('4000', 'revenue');

        $uuid = $this->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => now()->toDateString(),
            'description' => 'Entry',
            'lines' => [
                ['account_uuid' => $cash, 'debit' => 100, 'credit' => 0],
                ['account_uuid' => $revenue, 'debit' => 0, 'credit' => 100],
            ],
        ])->json('data.uuid');

        $this->putJson("/api/v1/accounting/journal-entries/{$uuid}/post")->assertStatus(200);

        $this->putJson("/api/v1/accounting/journal-entries/{$uuid}/post")
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'JOURNAL_INVALID_TRANSITION');
    }

    public function test_reverse_posted_entry_creates_negated_entry(): void
    {
        $cash = $this->createAccount('1000', 'asset');
        $revenue = $this->createAccount('4000', 'revenue');

        $uuid = $this->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => now()->toDateString(),
            'description' => 'Entry to reverse',
            'lines' => [
                ['account_uuid' => $cash, 'debit' => 200, 'credit' => 0],
                ['account_uuid' => $revenue, 'debit' => 0, 'credit' => 200],
            ],
        ])->json('data.uuid');

        $this->putJson("/api/v1/accounting/journal-entries/{$uuid}/post")->assertStatus(200);

        $reversal = $this->putJson("/api/v1/accounting/journal-entries/{$uuid}/reverse")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'posted');

        $this->assertStringStartsWith('Reversal of ', (string) $reversal->json('data.description'));
        $this->assertDatabaseHas('journal_lines', [
            'journal_entry_id' => $reversal->json('data.uuid') === null ? 0 : JournalEntry::where('uuid', $reversal->json('data.uuid'))->value('id'),
            'debit' => '0.00',
            'credit' => '200.00',
        ]);
        $this->assertDatabaseHas('journal_entries', [
            'uuid' => $uuid,
            'status' => 'reversed',
        ]);
    }

    public function test_reverse_draft_entry_is_rejected(): void
    {
        $cash = $this->createAccount('1000', 'asset');
        $revenue = $this->createAccount('4000', 'revenue');

        $uuid = $this->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => now()->toDateString(),
            'description' => 'Entry',
            'lines' => [
                ['account_uuid' => $cash, 'debit' => 100, 'credit' => 0],
                ['account_uuid' => $revenue, 'debit' => 0, 'credit' => 100],
            ],
        ])->json('data.uuid');

        $this->putJson("/api/v1/accounting/journal-entries/{$uuid}/reverse")
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'JOURNAL_INVALID_TRANSITION');
    }

    public function test_posted_entry_into_closed_period_is_rejected(): void
    {
        $periodStart = now()->startOfMonth()->toDateString();
        $periodEnd = now()->endOfMonth()->toDateString();

        $periodUuid = $this->postJson('/api/v1/accounting/periods', [
            'name' => 'Closed test period',
            'starts_at' => $periodStart,
            'ends_at' => $periodEnd,
        ])->assertStatus(201)->json('data.uuid');

        $this->putJson("/api/v1/accounting/periods/{$periodUuid}/close")->assertStatus(200);

        $cash = $this->createAccount('1000', 'asset');
        $revenue = $this->createAccount('4000', 'revenue');

        $entryUuid = $this->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => now()->toDateString(),
            'description' => 'Entry in closed period',
            'lines' => [
                ['account_uuid' => $cash, 'debit' => 100, 'credit' => 0],
                ['account_uuid' => $revenue, 'debit' => 0, 'credit' => 100],
            ],
        ])->json('data.uuid');

        $this->putJson("/api/v1/accounting/journal-entries/{$entryUuid}/post")
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'ACCOUNTING_PERIOD_CLOSED');
    }

    public function test_period_close_lock_and_transitions(): void
    {
        $periodUuid = $this->postJson('/api/v1/accounting/periods', [
            'name' => 'Period',
            'starts_at' => now()->startOfMonth()->toDateString(),
            'ends_at' => now()->endOfMonth()->toDateString(),
        ])->json('data.uuid');

        $this->putJson("/api/v1/accounting/periods/{$periodUuid}/close")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'closed');

        $this->putJson("/api/v1/accounting/periods/{$periodUuid}/close")
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'JOURNAL_INVALID_TRANSITION');

        $this->putJson("/api/v1/accounting/periods/{$periodUuid}/lock")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'locked');
    }

    public function test_payment_completes_audit_and_auto_posts(): void
    {
        $this->createAccount('1000', 'asset');
        $this->createAccount('1100', 'asset');
        $this->createAccount('4000', 'revenue');

        $patient = Patient::factory()->create(['company_id' => $this->company->id]);

        $invoiceUuid = $this->postJson('/api/v1/billing/invoices', [
            'patient_uuid' => $patient->uuid,
            'items' => [['description' => 'Consultation', 'quantity' => 1, 'unit_price' => 100]],
        ])->json('data.uuid');

        $this->putJson("/api/v1/billing/invoices/{$invoiceUuid}/issue")->assertStatus(200);
        $this->postJson("/api/v1/billing/invoices/{$invoiceUuid}/payments", ['method' => 'cash', 'amount' => 100])->assertStatus(201);

        $this->assertDatabaseHas('journal_entries', [
            'company_id' => $this->company->id,
            'reference_type' => 'payment',
            'status' => 'posted',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'company_id' => $this->company->id,
            'action' => 'payment.completed',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'company_id' => $this->company->id,
            'action' => 'journal.posted',
        ]);
    }
}
