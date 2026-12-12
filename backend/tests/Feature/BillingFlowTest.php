<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\RBAC\AssignRoleAction;
use App\Enums\MembershipStatus;
use App\Models\Account;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Tenant\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Company $company;

    private Branch $branch;

    private Patient $patient;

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

        $this->patient = Patient::factory()->create(['company_id' => $this->company->id]);

        $this->grantPermissions([
            'billing.view', 'billing.create', 'billing.update', 'billing.cancel',
            'payments.create', 'payments.refund',
            'insurance.view', 'insurance.manage',
        ]);

        $this->actingAs($this->user);
    }

    public function test_store_invoice_computes_totals_server_side(): void
    {
        $response = $this->postJson('/api/v1/billing/invoices', [
            'patient_uuid' => $this->patient->uuid,
            'items' => [
                ['description' => 'Consultation', 'item_type' => 'consultation', 'quantity' => 2, 'unit_price' => 100, 'tax_rate' => 5, 'discount_amount' => 10],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.subtotal', '200.00')
            ->assertJsonPath('data.tax_amount', '10.00')
            ->assertJsonPath('data.discount_amount', '10.00')
            ->assertJsonPath('data.total_amount', '200.00')
            ->assertJsonPath('data.balance_amount', '200.00')
            ->assertJsonCount(1, 'data.items');
    }

    public function test_invoice_cannot_be_created_without_items(): void
    {
        $response = $this->postJson('/api/v1/billing/invoices', [
            'patient_uuid' => $this->patient->uuid,
            'items' => [],
        ]);

        $response->assertStatus(422);
    }

    public function test_issue_and_pay_invoice_flow(): void
    {
        $create = $this->postJson('/api/v1/billing/invoices', [
            'patient_uuid' => $this->patient->uuid,
            'items' => [['description' => 'Consultation', 'quantity' => 1, 'unit_price' => 150]],
        ])->assertStatus(201);
        $uuid = $create->json('data.uuid');

        $this->putJson("/api/v1/billing/invoices/{$uuid}/issue")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'issued');

        $payment = $this->postJson("/api/v1/billing/invoices/{$uuid}/payments", [
            'method' => 'cash',
            'amount' => 100,
        ])->assertStatus(201);

        $this->assertSame('100.00', $payment->json('data.amount'));

        $this->getJson("/api/v1/billing/invoices/{$uuid}")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'partially_paid')
            ->assertJsonPath('data.paid_amount', '100.00')
            ->assertJsonPath('data.balance_amount', '50.00');

        $this->postJson("/api/v1/billing/invoices/{$uuid}/payments", [
            'method' => 'card',
            'amount' => 50,
        ])->assertStatus(201);

        $this->getJson("/api/v1/billing/invoices/{$uuid}")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.balance_amount', '0.00');
    }

    public function test_overpayment_is_rejected(): void
    {
        $create = $this->postJson('/api/v1/billing/invoices', [
            'patient_uuid' => $this->patient->uuid,
            'items' => [['description' => 'Procedure', 'quantity' => 1, 'unit_price' => 100]],
        ])->assertStatus(201);
        $uuid = $create->json('data.uuid');

        $this->putJson("/api/v1/billing/invoices/{$uuid}/issue")->assertStatus(200);

        $this->postJson("/api/v1/billing/invoices/{$uuid}/payments", [
            'method' => 'cash',
            'amount' => 150,
        ])->assertStatus(422)
            ->assertJsonPath('error.code', 'PAYMENT_OVERPAYMENT');
    }

    public function test_non_positive_payment_is_rejected(): void
    {
        $create = $this->postJson('/api/v1/billing/invoices', [
            'patient_uuid' => $this->patient->uuid,
            'items' => [['description' => 'Procedure', 'quantity' => 1, 'unit_price' => 100]],
        ])->assertStatus(201);
        $uuid = $create->json('data.uuid');

        $this->postJson("/api/v1/billing/invoices/{$uuid}/payments", [
            'method' => 'cash',
            'amount' => 0,
        ])->assertStatus(422);
    }

    public function test_refund_payment_restores_balance(): void
    {
        $create = $this->postJson('/api/v1/billing/invoices', [
            'patient_uuid' => $this->patient->uuid,
            'items' => [['description' => 'Procedure', 'quantity' => 1, 'unit_price' => 100]],
        ])->assertStatus(201);
        $uuid = $create->json('data.uuid');
        $this->putJson("/api/v1/billing/invoices/{$uuid}/issue")->assertStatus(200);

        $payment = $this->postJson("/api/v1/billing/invoices/{$uuid}/payments", [
            'method' => 'cash',
            'amount' => 100,
        ])->assertStatus(201);
        $paymentUuid = $payment->json('data.uuid');

        $this->putJson("/api/v1/billing/invoices/{$uuid}/payments/{$paymentUuid}/refund", [
            'reason' => 'Duplicate payment',
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'refunded');

        $this->getJson("/api/v1/billing/invoices/{$uuid}")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'issued')
            ->assertJsonPath('data.balance_amount', '100.00');
    }

    public function test_paid_invoice_cannot_be_cancelled(): void
    {
        $create = $this->postJson('/api/v1/billing/invoices', [
            'patient_uuid' => $this->patient->uuid,
            'items' => [['description' => 'Procedure', 'quantity' => 1, 'unit_price' => 100]],
        ])->assertStatus(201);
        $uuid = $create->json('data.uuid');
        $this->putJson("/api/v1/billing/invoices/{$uuid}/issue")->assertStatus(200);
        $this->postJson("/api/v1/billing/invoices/{$uuid}/payments", ['method' => 'cash', 'amount' => 100])->assertStatus(201);

        $this->putJson("/api/v1/billing/invoices/{$uuid}/cancel", ['reason' => 'Mistake'])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'INVOICE_INVALID_TRANSITION');
    }

    public function test_draft_invoice_can_be_cancelled(): void
    {
        $create = $this->postJson('/api/v1/billing/invoices', [
            'patient_uuid' => $this->patient->uuid,
            'items' => [['description' => 'Procedure', 'quantity' => 1, 'unit_price' => 100]],
        ])->assertStatus(201);
        $uuid = $create->json('data.uuid');

        $this->putJson("/api/v1/billing/invoices/{$uuid}/cancel", ['reason' => 'Patient declined'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'cancelled');
    }

    public function test_insurance_claim_lifecycle(): void
    {
        $create = $this->postJson('/api/v1/billing/invoices', [
            'patient_uuid' => $this->patient->uuid,
            'items' => [['description' => 'Procedure', 'quantity' => 1, 'unit_price' => 500]],
        ])->assertStatus(201);
        $uuid = $create->json('data.uuid');
        $this->putJson("/api/v1/billing/invoices/{$uuid}/issue")->assertStatus(200);

        $claim = $this->postJson("/api/v1/billing/invoices/{$uuid}/insurance-claims", [
            'provider' => 'Acme Health',
            'policy_number' => 'POL-123',
        ])->assertStatus(201)
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.submitted_amount', '500.00');

        $claimUuid = $claim->json('data.uuid');

        $this->putJson("/api/v1/billing/insurance-claims/{$claimUuid}/submit")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'submitted');

        $this->putJson("/api/v1/billing/insurance-claims/{$claimUuid}/process", [
            'approved' => true,
            'approved_amount' => 450,
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.approved_amount', '450.00');

        $this->getJson('/api/v1/billing/insurance-claims')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_claims_require_issued_invoice(): void
    {
        $create = $this->postJson('/api/v1/billing/invoices', [
            'patient_uuid' => $this->patient->uuid,
            'items' => [['description' => 'Procedure', 'quantity' => 1, 'unit_price' => 500]],
        ])->assertStatus(201);
        $uuid = $create->json('data.uuid');

        $this->postJson("/api/v1/billing/invoices/{$uuid}/insurance-claims", ['provider' => 'Acme'])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'INVOICE_INVALID_TRANSITION');
    }

    public function test_invoice_issue_records_audit_and_skips_missing_accounts(): void
    {
        $create = $this->postJson('/api/v1/billing/invoices', [
            'patient_uuid' => $this->patient->uuid,
            'items' => [['description' => 'Procedure', 'quantity' => 1, 'unit_price' => 100]],
        ])->assertStatus(201);
        $uuid = $create->json('data.uuid');

        $this->putJson("/api/v1/billing/invoices/{$uuid}/issue")->assertStatus(200);

        $this->assertDatabaseHas('audit_logs', [
            'company_id' => $this->company->id,
            'action' => 'invoice.issued',
            'entity_type' => 'invoice',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'company_id' => $this->company->id,
            'action' => 'accounting.auto_post_skipped',
        ]);
    }

    public function test_invoice_issue_auto_posts_journal_when_accounts_exist(): void
    {
        Account::factory()->create(['company_id' => $this->company->id, 'code' => '1100', 'is_active' => true]);
        Account::factory()->create(['company_id' => $this->company->id, 'code' => '4000', 'is_active' => true]);

        $create = $this->postJson('/api/v1/billing/invoices', [
            'patient_uuid' => $this->patient->uuid,
            'items' => [['description' => 'Procedure', 'quantity' => 1, 'unit_price' => 100]],
        ])->assertStatus(201);
        $uuid = $create->json('data.uuid');

        $this->putJson("/api/v1/billing/invoices/{$uuid}/issue")->assertStatus(200);

        $this->assertDatabaseHas('journal_entries', [
            'company_id' => $this->company->id,
            'reference_type' => 'invoice',
            'status' => 'posted',
        ]);
        $this->assertDatabaseMissing('audit_logs', [
            'company_id' => $this->company->id,
            'action' => 'accounting.auto_post_skipped',
        ]);
    }

    public function test_user_without_billing_permission_is_forbidden(): void
    {
        $other = User::factory()->create();
        $this->actingAs($other);

        $this->getJson('/api/v1/billing/invoices')->assertStatus(403);
    }

    public function test_tenant_isolation_for_invoices(): void
    {
        $otherCompany = Company::factory()->create();
        $foreignPatient = Patient::factory()->create(['company_id' => $otherCompany->id]);

        $response = $this->postJson('/api/v1/billing/invoices', [
            'patient_uuid' => $foreignPatient->uuid,
            'items' => [['description' => 'Procedure', 'quantity' => 1, 'unit_price' => 100]],
        ]);

        $response->assertStatus(404);
    }
}
