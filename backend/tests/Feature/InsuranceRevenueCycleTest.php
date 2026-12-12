<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\RBAC\AssignRoleAction;
use App\Enums\MembershipStatus;
use App\Enums\PatientInsurancePolicyStatus;
use App\Models\AccountingPeriod;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Encounter;
use App\Models\InsuranceClaim;
use App\Models\InsuranceEligibilityCheck;
use App\Models\InsurancePayer;
use App\Models\InsurancePlan;
use App\Models\InsurancePreAuthorization;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\PatientInsurancePolicy;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Tenant\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class InsuranceRevenueCycleTest extends TestCase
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
            $permission = Permission::where('code', $code)->first();
            if ($permission === null) {
                $permission = Permission::factory()->create(compact('code'));
            }
            $role->permissions()->attach($permission);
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
            'insurance-payers.view', 'insurance-payers.manage',
            'insurance-plans.view', 'insurance-plans.manage',
            'patient-policies.view', 'patient-policies.manage',
            'eligibility-checks.create',
            'pre-authorizations.view', 'pre-authorizations.create', 'pre-authorizations.decide',
            'insurance-claims.view', 'insurance-claims.create', 'insurance-claims.submit',
            'insurance-claims.adjudicate', 'insurance-claims.resubmit',
            'insurance-remittances.view', 'insurance-remittances.manage',
            'billing.view', 'billing.create', 'billing.update',
        ]);

        $this->actingAs($this->user);
    }

    private function createPayer(string $code = 'PAY-1', string $name = 'Acme Health Insurance'): array
    {
        $response = $this->postJson('/api/v1/insurance/payers', [
            'code' => $code,
            'name' => $name,
            'payer_type' => 'private',
            'contact_email' => 'claims@acme.test',
            'status' => 'active',
            'payment_terms_days' => 30,
        ]);

        $response->assertStatus(201)->assertJsonPath('data.status', 'active');
        $data = $response->json('data');
        $data['id'] = InsurancePayer::where('uuid', $data['uuid'])->value('id');

        return $data;
    }

    private function createPlan(string $payerUuid, array $overrides = []): array
    {
        $response = $this->postJson('/api/v1/insurance/plans', array_merge([
            'payer_uuid' => $payerUuid,
            'code' => 'PLN-'.strtoupper(substr(uniqid('', true), -6)),
            'name' => 'Comprehensive PPO',
            'plan_type' => 'ppo',
            'coverage_percentage' => 90,
            'deductible_amount' => 100,
            'copay_amount' => 20,
            'annual_limit' => 10000,
            'requires_pre_authorization' => false,
            'effective_from' => now()->subYear()->toDateString(),
            'effective_to' => now()->addYear()->toDateString(),
            'status' => 'active',
        ], $overrides));

        $response->assertStatus(201)->assertJsonPath('data.status', 'active');
        $data = $response->json('data');
        $data['id'] = InsurancePlan::where('uuid', $data['uuid'])->value('id');

        return $data;
    }

    private function registerPolicy(string $planUuid, string $patientUuid, array $overrides = []): array
    {
        $response = $this->postJson("/api/v1/insurance/patients/{$patientUuid}/insurance-policies", array_merge([
            'plan_uuid' => $planUuid,
            'member_number' => 'MEM-'.uniqid(),
            'policy_number' => 'POL-'.uniqid(),
            'holder_name' => $this->patient->name,
            'holder_relationship' => 'self',
            'effective_from' => now()->subMonth()->toDateString(),
            'effective_to' => now()->addMonths(6)->toDateString(),
            'is_primary' => true,
        ], $overrides));

        $response->assertStatus(201)->assertJsonPath('data.status', 'active');
        $data = $response->json('data');
        $data['id'] = PatientInsurancePolicy::where('uuid', $data['uuid'])->value('id');

        return $data;
    }

    private function createIssuedInvoice(array $overrides = []): array
    {
        $response = $this->postJson('/api/v1/billing/invoices', array_merge([
            'patient_uuid' => $this->patient->uuid,
            'items' => [['description' => 'Surgery Procedure', 'quantity' => 1, 'unit_price' => 500]],
        ], $overrides));
        $response->assertStatus(201);
        $uuid = $response->json('data.uuid');

        $this->putJson("/api/v1/billing/invoices/{$uuid}/issue")->assertStatus(200);

        return $this->getJson("/api/v1/billing/invoices/{$uuid}")->json('data');
    }

    public function test_payer_crud_lifecycle(): void
    {
        $payer = $this->createPayer();
        $this->assertArrayHasKey('uuid', $payer);

        $this->getJson('/api/v1/insurance/payers')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $this->putJson("/api/v1/insurance/payers/{$payer['uuid']}", [
            'code' => 'PAY-1',
            'name' => 'Acme Health Insurance Updated',
            'payer_type' => 'private',
            'status' => 'active',
        ])->assertStatus(200)
            ->assertJsonPath('data.name', 'Acme Health Insurance Updated');

        $this->getJson("/api/v1/insurance/payers/{$payer['uuid']}")->assertStatus(200);
    }

    public function test_plan_requires_company_payer(): void
    {
        $otherCompany = Company::factory()->create();
        $foreignPayer = InsurancePayer::factory()->create(['company_id' => $otherCompany->id]);

        $this->postJson('/api/v1/insurance/plans', [
            'payer_uuid' => $foreignPayer->uuid,
            'code' => 'PLN-X',
            'name' => 'Foreign Plan',
            'plan_type' => 'hmo',
            'coverage_percentage' => 80,
            'deductible_amount' => 0,
            'copay_amount' => 0,
            'effective_from' => now()->toDateString(),
            'status' => 'active',
        ])->assertStatus(403)
            ->assertJsonPath('error.code', 'INSURANCE_CROSS_TENANT_REFERENCE');
    }

    public function test_register_policy_demotes_existing_primary(): void
    {
        $payer = $this->createPayer();
        $plan = $this->createPlan($payer['uuid']);

        $first = $this->registerPolicy($plan['uuid'], $this->patient->uuid);
        $second = $this->registerPolicy($plan['uuid'], $this->patient->uuid);

        $this->assertSame(true, $second['is_primary']);
        $this->assertDatabaseHas('patient_insurance_policies', [
            'id' => $first['id'],
            'is_primary' => false,
        ]);
    }

    public function test_policy_cannot_reference_foreign_plan(): void
    {
        $otherCompany = Company::factory()->create();
        $foreignPayer = InsurancePayer::factory()->create(['company_id' => $otherCompany->id]);
        $foreignPlan = InsurancePlan::factory()->create(['company_id' => $otherCompany->id, 'insurance_payer_id' => $foreignPayer->id]);

        $this->postJson("/api/v1/insurance/patients/{$this->patient->uuid}/insurance-policies", [
            'plan_uuid' => $foreignPlan->uuid,
            'member_number' => 'MEM-1',
            'policy_number' => 'POL-1',
            'holder_name' => 'Test Holder',
            'holder_relationship' => 'self',
            'effective_from' => now()->toDateString(),
        ])->assertStatus(403)
            ->assertJsonPath('error.code', 'INSURANCE_CROSS_TENANT_REFERENCE');
    }

    public function test_policy_verify_and_deactivate(): void
    {
        $payer = $this->createPayer();
        $plan = $this->createPlan($payer['uuid']);
        $policy = $this->registerPolicy($plan['uuid'], $this->patient->uuid);

        $this->postJson("/api/v1/insurance/policies/{$policy['uuid']}/verify")
            ->assertStatus(200)
            ->assertJsonPath('data.verified_at', fn ($value) => $value !== null);

        $this->postJson("/api/v1/insurance/policies/{$policy['uuid']}/deactivate")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertDatabaseHas('patient_insurance_policies', [
            'id' => $policy['id'],
            'status' => PatientInsurancePolicyStatus::Cancelled->value,
        ]);
    }

    public function test_eligibility_check_records_result(): void
    {
        $payer = $this->createPayer();
        $plan = $this->createPlan($payer['uuid']);
        $policy = $this->registerPolicy($plan['uuid'], $this->patient->uuid);

        $this->postJson("/api/v1/insurance/policies/{$policy['uuid']}/eligibility-checks")
            ->assertStatus(201)
            ->assertJsonPath('data.status', 'eligible')
            ->assertJsonPath('data.coverage_percentage', '90.00')
            ->assertJsonPath('data.response_code', 'ELIGIBLE');

        $this->getJson("/api/v1/insurance/policies/{$policy['uuid']}/eligibility-checks")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_pre_authorization_lifecycle(): void
    {
        $payer = $this->createPayer();
        $plan = $this->createPlan($payer['uuid'], ['requires_pre_authorization' => true]);
        $policy = $this->registerPolicy($plan['uuid'], $this->patient->uuid);

        $preAuth = $this->postJson('/api/v1/insurance/pre-authorizations', [
            'patient_uuid' => $this->patient->uuid,
            'patient_insurance_policy_uuid' => $policy['uuid'],
            'service_type' => 'surgery',
            'requested_amount' => 5000,
            'notes' => 'Cardiac bypass',
        ])->assertStatus(201)
            ->assertJsonPath('data.status', 'draft')
            ->json('data');

        $this->postJson("/api/v1/insurance/pre-authorizations/{$preAuth['uuid']}/submit")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.masked_authorization_number', fn ($value) => is_string($value) && $value !== '');

        $this->postJson("/api/v1/insurance/pre-authorizations/{$preAuth['uuid']}/decision", [
            'decision' => 'approved',
            'approved_amount' => 4800,
            'valid_from' => now()->toDateString(),
            'valid_to' => now()->addDays(45)->toDateString(),
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.approved_amount', '4800.00');

        $this->getJson('/api/v1/insurance/pre-authorizations')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_pre_authorization_decision_requires_pending(): void
    {
        $payer = $this->createPayer();
        $plan = $this->createPlan($payer['uuid']);
        $policy = $this->registerPolicy($plan['uuid'], $this->patient->uuid);

        $preAuth = $this->postJson('/api/v1/insurance/pre-authorizations', [
            'patient_uuid' => $this->patient->uuid,
            'patient_insurance_policy_uuid' => $policy['uuid'],
            'service_type' => 'consultation',
            'requested_amount' => 200,
        ])->assertStatus(201)->json('data');

        $this->postJson("/api/v1/insurance/pre-authorizations/{$preAuth['uuid']}/decision", [
            'decision' => 'approved',
        ])->assertStatus(409)
            ->assertJsonPath('error.code', 'INSURANCE_INVALID_PREAUTH_TRANSITION');
    }

    public function test_claim_requires_issued_invoice(): void
    {
        $response = $this->postJson('/api/v1/billing/invoices', [
            'patient_uuid' => $this->patient->uuid,
            'items' => [['description' => 'Consultation', 'quantity' => 1, 'unit_price' => 100]],
        ])->assertStatus(201);
        $invoiceUuid = $response->json('data.uuid');

        $this->postJson("/api/v1/insurance/claims/from-invoice/{$invoiceUuid}")
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'INVOICE_INVALID_TRANSITION');
    }

    public function test_claim_requires_active_policy(): void
    {
        $invoice = $this->createIssuedInvoice();

        $this->postJson("/api/v1/insurance/claims/from-invoice/{$invoice['uuid']}")
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'INSURANCE_POLICY_NOT_ACTIVE');
    }

    public function test_claim_requires_pre_authorization_when_plan_requires_it(): void
    {
        $payer = $this->createPayer();
        $plan = $this->createPlan($payer['uuid'], ['requires_pre_authorization' => true]);
        $this->registerPolicy($plan['uuid'], $this->patient->uuid);
        $invoice = $this->createIssuedInvoice();

        $this->postJson("/api/v1/insurance/claims/from-invoice/{$invoice['uuid']}")
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'INSURANCE_PREAUTH_UNAVAILABLE');
    }

    public function test_full_claim_revenue_cycle(): void
    {
        $payer = $this->createPayer();
        $plan = $this->createPlan($payer['uuid']);
        $this->registerPolicy($plan['uuid'], $this->patient->uuid);
        $invoice = $this->createIssuedInvoice();

        $claim = $this->postJson("/api/v1/insurance/claims/from-invoice/{$invoice['uuid']}")
            ->assertStatus(201)
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.total_claimed', '500.00')
            ->assertJsonCount(1, 'data.lines')
            ->json('data');

        $claimUuid = $claim['uuid'];
        $claimId = InsuranceClaim::where('uuid', $claimUuid)->value('id');

        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/validate")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'ready');

        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/submit")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'submitted')
            ->assertJsonPath('data.submitted_at', fn ($value) => $value !== null);

        $this->assertDatabaseHas('insurance_claim_submissions', [
            'insurance_claim_id' => $claimId,
            'attempt_number' => 1,
            'submission_channel' => 'manual',
        ]);

        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/acknowledge")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'under_review');

        $lineUuid = $claim['lines'][0]['uuid'];

        $adjudicated = $this->postJson("/api/v1/insurance/claims/{$claimUuid}/adjudicate", [
            'decision' => 'accepted',
            'lines' => [
                ['line_uuid' => $lineUuid, 'approved_amount' => 450, 'denied_amount' => 50],
            ],
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'partially_accepted')
            ->assertJsonPath('data.total_approved', '450.00')
            ->assertJsonPath('data.total_denied', '50.00')
            ->assertJsonPath('data.patient_responsibility', '215.00')
            ->json('data');

        $this->assertSame('50.00', $adjudicated['lines'][0]['denied_amount']);
        $this->assertSame('450.00', $adjudicated['lines'][0]['approved_amount']);
    }

    public function test_adjudication_rejects_amounts_exceeding_claimed(): void
    {
        $payer = $this->createPayer();
        $plan = $this->createPlan($payer['uuid']);
        $this->registerPolicy($plan['uuid'], $this->patient->uuid);
        $invoice = $this->createIssuedInvoice();

        $claim = $this->postJson("/api/v1/insurance/claims/from-invoice/{$invoice['uuid']}")->assertStatus(201)->json('data');
        $claimUuid = $claim['uuid'];
        $lineUuid = $claim['lines'][0]['uuid'];

        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/validate")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/submit")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/acknowledge")->assertStatus(200);

        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/adjudicate", [
            'lines' => [
                ['line_uuid' => $lineUuid, 'approved_amount' => 600, 'denied_amount' => 0],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('error.code', 'INSURANCE_CLAIM_LINE_TOTALS');
    }

    public function test_resubmit_carries_denied_and_partial_lines(): void
    {
        $payer = $this->createPayer();
        $plan = $this->createPlan($payer['uuid']);
        $this->registerPolicy($plan['uuid'], $this->patient->uuid);
        $invoice = $this->createIssuedInvoice();

        $claim = $this->postJson("/api/v1/insurance/claims/from-invoice/{$invoice['uuid']}")->assertStatus(201)->json('data');
        $claimUuid = $claim['uuid'];
        $claimId = InsuranceClaim::where('uuid', $claimUuid)->value('id');
        $lineUuid = $claim['lines'][0]['uuid'];

        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/validate")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/submit")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/acknowledge")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/adjudicate", [
            'decision' => 'resubmission_required',
            'lines' => [
                ['line_uuid' => $lineUuid, 'approved_amount' => 200, 'denied_amount' => 300, 'denial_code' => 'CO-23', 'denial_reason' => 'Not covered'],
            ],
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'resubmission_required');

        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/resubmit")
            ->assertStatus(201)
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.total_claimed', '300.00')
            ->assertJsonPath('data.version', 2)
            ->assertJsonPath('data.parent_claim_uuid', $claimUuid);

        $this->getJson("/api/v1/insurance/claims/{$claimUuid}")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'resubmitted');
    }

    public function test_remittance_record_apply_and_reverse(): void
    {
        $payer = $this->createPayer();
        $plan = $this->createPlan($payer['uuid']);
        $this->registerPolicy($plan['uuid'], $this->patient->uuid);
        $invoice = $this->createIssuedInvoice();

        $claim = $this->postJson("/api/v1/insurance/claims/from-invoice/{$invoice['uuid']}")->assertStatus(201)->json('data');
        $claimUuid = $claim['uuid'];

        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/validate")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/submit")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/acknowledge")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/adjudicate", [
            'decision' => 'accepted',
            'lines' => [
                ['line_uuid' => $claim['lines'][0]['uuid'], 'approved_amount' => 500, 'denied_amount' => 0],
            ],
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'accepted')
            ->assertJsonPath('data.patient_responsibility', '170.00');

        $remittance = $this->postJson('/api/v1/insurance/remittances', [
            'payer_uuid' => $payer['uuid'],
            'received_at' => now()->toDateString(),
            'total_amount' => 500,
            'reference' => 'ERA-2026-001',
        ])->assertStatus(201)
            ->assertJsonPath('data.status', 'received')
            ->assertJsonPath('data.unapplied_amount', '500.00')
            ->json('data');

        $this->postJson("/api/v1/insurance/remittances/{$remittance['uuid']}/apply", [
            'lines' => [
                ['claim_uuid' => $claimUuid, 'paid_amount' => 500],
            ],
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'applied')
            ->assertJsonPath('data.unapplied_amount', '0.00');

        $this->assertDatabaseHas('insurance_claim_submissions', [
            'insurance_claim_id' => InsuranceClaim::where('uuid', $claimUuid)->value('id'),
        ]);

        $this->assertDatabaseHas('payments', [
            'invoice_id' => Invoice::where('uuid', $invoice['uuid'])->value('id'),
            'reference' => 'REM:'.$remittance['remittance_number'],
            'status' => 'completed',
        ]);

        $this->getJson("/api/v1/insurance/claims/{$claimUuid}")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.total_paid', '500.00');

        $this->postJson("/api/v1/insurance/remittances/{$remittance['uuid']}/reverse")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'reversed');

        $this->getJson("/api/v1/insurance/claims/{$claimUuid}")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'accepted')
            ->assertJsonPath('data.total_paid', '0.00');

        $this->assertDatabaseHas('payments', [
            'invoice_id' => Invoice::where('uuid', $invoice['uuid'])->value('id'),
            'status' => 'refunded',
        ]);
    }

    public function test_remittance_cannot_overapply(): void
    {
        $payer = $this->createPayer();
        $plan = $this->createPlan($payer['uuid']);
        $this->registerPolicy($plan['uuid'], $this->patient->uuid);
        $invoice = $this->createIssuedInvoice();

        $claim = $this->postJson("/api/v1/insurance/claims/from-invoice/{$invoice['uuid']}")->assertStatus(201)->json('data');
        $claimUuid = $claim['uuid'];

        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/validate")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/submit")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/acknowledge")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/adjudicate", [
            'decision' => 'accepted',
            'lines' => [
                ['line_uuid' => $claim['lines'][0]['uuid'], 'approved_amount' => 500, 'denied_amount' => 0],
            ],
        ])->assertStatus(200);

        $remittance = $this->postJson('/api/v1/insurance/remittances', [
            'payer_uuid' => $payer['uuid'],
            'total_amount' => 600,
        ])->assertStatus(201)->json('data');

        $this->postJson("/api/v1/insurance/remittances/{$remittance['uuid']}/apply", [
            'lines' => [
                ['claim_uuid' => $claimUuid, 'paid_amount' => 600],
            ],
        ])->assertStatus(409)
            ->assertJsonPath('error.code', 'INSURANCE_REMITTANCE_OVERAPPLICATION');
    }

    public function test_duplicate_claim_for_invoice_is_rejected(): void
    {
        $payer = $this->createPayer();
        $plan = $this->createPlan($payer['uuid']);
        $this->registerPolicy($plan['uuid'], $this->patient->uuid);
        $invoice = $this->createIssuedInvoice();

        $this->postJson("/api/v1/insurance/claims/from-invoice/{$invoice['uuid']}")->assertStatus(201);

        $this->postJson("/api/v1/insurance/claims/from-invoice/{$invoice['uuid']}")
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'INSURANCE_DUPLICATE_ACTIVE_CLAIM');
    }

    public function test_dashboard_returns_aggregates(): void
    {
        $this->getJson('/api/v1/insurance/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('data.outstanding_claims', 0)
            ->assertJsonPath('data.submitted_amount', 0)
            ->assertJsonPath('data.paid_amount', 0)
            ->assertJsonPath('data.denial_rate', 0);
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $other = User::factory()->create();
        $this->actingAs($other);

        $this->getJson('/api/v1/insurance/payers')->assertStatus(403);
        $this->getJson('/api/v1/insurance/claims')->assertStatus(403);
        $this->getJson('/api/v1/insurance/remittances')->assertStatus(403);
    }

    public function test_tenant_isolation_for_claims(): void
    {
        $otherCompany = Company::factory()->create();
        $otherPatient = Patient::factory()->create(['company_id' => $otherCompany->id]);
        $foreignPayer = InsurancePayer::factory()->create(['company_id' => $otherCompany->id]);
        $foreignPlan = InsurancePlan::factory()->create([
            'company_id' => $otherCompany->id,
            'insurance_payer_id' => $foreignPayer->id,
        ]);
        PatientInsurancePolicy::factory()->create([
            'company_id' => $otherCompany->id,
            'patient_id' => $otherPatient->id,
            'insurance_plan_id' => $foreignPlan->id,
        ]);

        $foreignEncounter = Encounter::factory()->create([
            'company_id' => $otherCompany->id,
            'patient_id' => $otherPatient->id,
            'branch_id' => Branch::factory()->create(['company_id' => $otherCompany->id])->id,
        ]);

        $this->postJson('/api/v1/insurance/pre-authorizations', [
            'patient_uuid' => $otherPatient->uuid,
            'patient_insurance_policy_uuid' => PatientInsurancePolicy::where('company_id', $otherCompany->id)->first()->uuid,
            'service_type' => 'consultation',
            'requested_amount' => 100,
        ])->assertStatus(404);

        $this->postJson('/api/v1/insurance/pre-authorizations', [
            'patient_uuid' => $this->patient->uuid,
            'patient_insurance_policy_uuid' => (string) Str::uuid(),
            'service_type' => 'consultation',
            'requested_amount' => 100,
        ])->assertStatus(404);

        $this->getJson('/api/v1/insurance/claims')->assertStatus(200)->assertJsonCount(0, 'data');
    }

    public function test_patient_responsibility_never_negative(): void
    {
        $payer = $this->createPayer();
        $plan = $this->createPlan($payer['uuid'], [
            'coverage_percentage' => 100,
            'deductible_amount' => 0,
            'copay_amount' => 0,
        ]);
        $this->registerPolicy($plan['uuid'], $this->patient->uuid);
        $invoice = $this->createIssuedInvoice();

        $claim = $this->postJson("/api/v1/insurance/claims/from-invoice/{$invoice['uuid']}")->assertStatus(201)->json('data');
        $claimUuid = $claim['uuid'];
        $lineUuid = $claim['lines'][0]['uuid'];

        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/validate")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/submit")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/acknowledge")->assertStatus(200);

        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/adjudicate", [
            'lines' => [
                ['line_uuid' => $lineUuid, 'approved_amount' => 450, 'denied_amount' => 50],
            ],
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'partially_accepted')
            ->assertJsonPath('data.patient_responsibility', '50.00');

        $this->assertSame(50.0, (float) $this->getJson("/api/v1/insurance/claims/{$claimUuid}")->json('data.patient_responsibility'));
        $this->assertGreaterThanOrEqual(0, (float) $this->getJson("/api/v1/insurance/claims/{$claimUuid}")->json('data.patient_responsibility'));
    }

    public function test_adjudication_rejects_negative_amounts(): void
    {
        $payer = $this->createPayer();
        $plan = $this->createPlan($payer['uuid']);
        $this->registerPolicy($plan['uuid'], $this->patient->uuid);
        $invoice = $this->createIssuedInvoice();

        $claim = $this->postJson("/api/v1/insurance/claims/from-invoice/{$invoice['uuid']}")->assertStatus(201)->json('data');
        $claimUuid = $claim['uuid'];
        $lineUuid = $claim['lines'][0]['uuid'];

        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/validate")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/submit")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/acknowledge")->assertStatus(200);

        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/adjudicate", [
            'lines' => [
                ['line_uuid' => $lineUuid, 'approved_amount' => 450, 'denied_amount' => -50],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    public function test_remittance_partial_application_and_duplicate_prevention(): void
    {
        $payer = $this->createPayer();
        $plan = $this->createPlan($payer['uuid']);
        $this->registerPolicy($plan['uuid'], $this->patient->uuid);
        $invoice = $this->createIssuedInvoice();

        $claim = $this->postJson("/api/v1/insurance/claims/from-invoice/{$invoice['uuid']}")->assertStatus(201)->json('data');
        $claimUuid = $claim['uuid'];

        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/validate")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/submit")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/acknowledge")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/adjudicate", [
            'decision' => 'accepted',
            'lines' => [
                ['line_uuid' => $claim['lines'][0]['uuid'], 'approved_amount' => 500, 'denied_amount' => 0],
            ],
        ])->assertStatus(200);

        $remittance = $this->postJson('/api/v1/insurance/remittances', [
            'payer_uuid' => $payer['uuid'],
            'total_amount' => 500,
        ])->assertStatus(201)->json('data');

        $this->postJson("/api/v1/insurance/remittances/{$remittance['uuid']}/apply", [
            'lines' => [
                ['claim_uuid' => $claimUuid, 'paid_amount' => 200],
            ],
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'partially_applied')
            ->assertJsonPath('data.unapplied_amount', '300.00');

        $this->getJson("/api/v1/insurance/claims/{$claimUuid}")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'partially_paid')
            ->assertJsonPath('data.total_paid', '200.00');

        $this->postJson("/api/v1/insurance/remittances/{$remittance['uuid']}/apply", [
            'lines' => [
                ['claim_uuid' => $claimUuid, 'paid_amount' => 100],
            ],
        ])->assertStatus(409)
            ->assertJsonPath('error.code', 'INSURANCE_REMITTANCE_ALREADY_APPLIED');

        $second = $this->postJson('/api/v1/insurance/remittances', [
            'payer_uuid' => $payer['uuid'],
            'total_amount' => 300,
        ])->assertStatus(201)->json('data');

        $this->postJson("/api/v1/insurance/remittances/{$second['uuid']}/apply", [
            'lines' => [
                ['claim_uuid' => $claimUuid, 'paid_amount' => 300],
            ],
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'applied')
            ->assertJsonPath('data.unapplied_amount', '0.00');

        $this->getJson("/api/v1/insurance/claims/{$claimUuid}")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.total_paid', '500.00');
    }

    public function test_remittance_apply_rejects_duplicate_claim_within_single_batch(): void
    {
        $payer = $this->createPayer();
        $plan = $this->createPlan($payer['uuid']);
        $this->registerPolicy($plan['uuid'], $this->patient->uuid);
        $invoice = $this->createIssuedInvoice([
            'items' => [
                ['description' => 'Surgery Procedure', 'quantity' => 1, 'unit_price' => 500],
                ['description' => 'Consultation', 'quantity' => 1, 'unit_price' => 500],
            ],
        ]);

        $claim = $this->postJson("/api/v1/insurance/claims/from-invoice/{$invoice['uuid']}")->assertStatus(201)->json('data');
        $claimUuid = $claim['uuid'];

        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/validate")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/submit")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/acknowledge")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/adjudicate", [
            'decision' => 'accepted',
            'lines' => [
                ['line_uuid' => $claim['lines'][0]['uuid'], 'approved_amount' => 500, 'denied_amount' => 0],
                ['line_uuid' => $claim['lines'][1]['uuid'], 'approved_amount' => 500, 'denied_amount' => 0],
            ],
        ])->assertStatus(200);

        $remittance = $this->postJson('/api/v1/insurance/remittances', [
            'payer_uuid' => $payer['uuid'],
            'total_amount' => 1000,
        ])->assertStatus(201)->json('data');

        $this->postJson("/api/v1/insurance/remittances/{$remittance['uuid']}/apply", [
            'lines' => [
                ['claim_uuid' => $claimUuid, 'paid_amount' => 300],
                ['claim_uuid' => $claimUuid, 'paid_amount' => 200],
            ],
        ])->assertStatus(409)
            ->assertJsonPath('error.code', 'INSURANCE_REMITTANCE_ALREADY_APPLIED');

        $this->getJson("/api/v1/insurance/claims/{$claimUuid}")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'accepted')
            ->assertJsonPath('data.total_paid', '0.00');
    }

    public function test_submitted_claim_is_immutable(): void
    {
        $payer = $this->createPayer();
        $plan = $this->createPlan($payer['uuid']);
        $this->registerPolicy($plan['uuid'], $this->patient->uuid);
        $invoice = $this->createIssuedInvoice();

        $claim = $this->postJson("/api/v1/insurance/claims/from-invoice/{$invoice['uuid']}")->assertStatus(201)->json('data');
        $claimUuid = $claim['uuid'];

        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/validate")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/submit")->assertStatus(200);

        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/cancel")
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'INSURANCE_INVALID_CLAIM_TRANSITION');

        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/validate")
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'INSURANCE_INVALID_CLAIM_TRANSITION');

        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/submit")
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'INSURANCE_INVALID_CLAIM_TRANSITION');

        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/adjudicate", [
            'lines' => [
                ['line_uuid' => $claim['lines'][0]['uuid'], 'approved_amount' => 500, 'denied_amount' => 0],
            ],
        ])->assertStatus(409)
            ->assertJsonPath('error.code', 'INSURANCE_INVALID_CLAIM_TRANSITION');
    }

    public function test_paid_claim_cannot_be_mutated_after_close(): void
    {
        $payer = $this->createPayer();
        $plan = $this->createPlan($payer['uuid']);
        $this->registerPolicy($plan['uuid'], $this->patient->uuid);
        $invoice = $this->createIssuedInvoice();

        $claim = $this->postJson("/api/v1/insurance/claims/from-invoice/{$invoice['uuid']}")->assertStatus(201)->json('data');
        $claimUuid = $claim['uuid'];

        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/validate")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/submit")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/acknowledge")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/adjudicate", [
            'decision' => 'accepted',
            'lines' => [
                ['line_uuid' => $claim['lines'][0]['uuid'], 'approved_amount' => 500, 'denied_amount' => 0],
            ],
        ])->assertStatus(200);

        $remittance = $this->postJson('/api/v1/insurance/remittances', [
            'payer_uuid' => $payer['uuid'],
            'total_amount' => 500,
        ])->assertStatus(201)->json('data');

        $this->postJson("/api/v1/insurance/remittances/{$remittance['uuid']}/apply", [
            'lines' => [
                ['claim_uuid' => $claimUuid, 'paid_amount' => 500],
            ],
        ])->assertStatus(200);

        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/close")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'closed');

        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/cancel")
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'INSURANCE_INVALID_CLAIM_TRANSITION');

        $lateRemittance = $this->postJson('/api/v1/insurance/remittances', [
            'payer_uuid' => $payer['uuid'],
            'total_amount' => 100,
        ])->assertStatus(201)->json('data');

        $this->postJson("/api/v1/insurance/remittances/{$lateRemittance['uuid']}/apply", [
            'lines' => [
                ['claim_uuid' => $claimUuid, 'paid_amount' => 100],
            ],
        ])->assertStatus(409)
            ->assertJsonPath('error.code', 'INSURANCE_INVALID_REMITTANCE_TRANSITION');
    }

    public function test_remittance_apply_rejects_cross_tenant_claim(): void
    {
        $payer = $this->createPayer();
        $plan = $this->createPlan($payer['uuid']);
        $this->registerPolicy($plan['uuid'], $this->patient->uuid);
        $invoice = $this->createIssuedInvoice();

        $claim = $this->postJson("/api/v1/insurance/claims/from-invoice/{$invoice['uuid']}")->assertStatus(201)->json('data');
        $claimUuid = $claim['uuid'];

        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/validate")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/submit")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/acknowledge")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/adjudicate", [
            'decision' => 'accepted',
            'lines' => [
                ['line_uuid' => $claim['lines'][0]['uuid'], 'approved_amount' => 500, 'denied_amount' => 0],
            ],
        ])->assertStatus(200);

        $otherCompany = Company::factory()->create();
        $otherPatient = Patient::factory()->create(['company_id' => $otherCompany->id]);
        $foreignPayer = InsurancePayer::factory()->create(['company_id' => $otherCompany->id]);
        $foreignPlan = InsurancePlan::factory()->create([
            'company_id' => $otherCompany->id,
            'insurance_payer_id' => $foreignPayer->id,
        ]);
        $foreignInvoice = Invoice::factory()->create([
            'company_id' => $otherCompany->id,
            'patient_id' => $otherPatient->id,
        ]);
        $foreignClaim = InsuranceClaim::factory()->create([
            'company_id' => $otherCompany->id,
            'patient_id' => $otherPatient->id,
            'invoice_id' => $foreignInvoice->id,
            'payer_id' => $foreignPayer->id,
            'plan_id' => $foreignPlan->id,
        ]);

        $remittance = $this->postJson('/api/v1/insurance/remittances', [
            'payer_uuid' => $payer['uuid'],
            'total_amount' => 500,
        ])->assertStatus(201)->json('data');

        $this->postJson("/api/v1/insurance/remittances/{$remittance['uuid']}/apply", [
            'lines' => [
                ['claim_uuid' => $foreignClaim->uuid, 'paid_amount' => 100],
            ],
        ])->assertStatus(403)
            ->assertJsonPath('error.code', 'INSURANCE_CROSS_TENANT_REFERENCE');
    }

    public function test_expired_eligibility_blocks_claim_validation(): void
    {
        $payer = $this->createPayer();
        $plan = $this->createPlan($payer['uuid']);
        $policy = $this->registerPolicy($plan['uuid'], $this->patient->uuid);
        $invoice = $this->createIssuedInvoice();

        $claim = $this->postJson("/api/v1/insurance/claims/from-invoice/{$invoice['uuid']}")->assertStatus(201)->json('data');
        $claimUuid = $claim['uuid'];

        $this->postJson("/api/v1/insurance/policies/{$policy['uuid']}/eligibility-checks")
            ->assertStatus(201)
            ->assertJsonPath('data.status', 'eligible');

        InsuranceEligibilityCheck::query()
            ->latest('id')
            ->first()
            ->update(['expires_at' => now()->subDay()]);

        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/validate")
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'INSURANCE_ELIGIBILITY_EXPIRED');
    }

    public function test_pre_authorization_expiry_blocks_claim_creation(): void
    {
        $payer = $this->createPayer();
        $plan = $this->createPlan($payer['uuid'], ['requires_pre_authorization' => true]);
        $policy = $this->registerPolicy($plan['uuid'], $this->patient->uuid);

        $preAuth = $this->postJson('/api/v1/insurance/pre-authorizations', [
            'patient_uuid' => $this->patient->uuid,
            'patient_insurance_policy_uuid' => $policy['uuid'],
            'service_type' => 'surgery',
            'requested_amount' => 500,
        ])->assertStatus(201)->json('data');

        $this->postJson("/api/v1/insurance/pre-authorizations/{$preAuth['uuid']}/submit")
            ->assertStatus(200);

        $this->postJson("/api/v1/insurance/pre-authorizations/{$preAuth['uuid']}/decision", [
            'decision' => 'approved',
            'approved_amount' => 500,
            'valid_from' => now()->subDay()->toDateString(),
            'valid_to' => now()->addDays(30)->toDateString(),
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'approved');

        $validInvoice = $this->createIssuedInvoice();
        $this->postJson("/api/v1/insurance/claims/from-invoice/{$validInvoice['uuid']}", [
            'pre_authorization_uuid' => $preAuth['uuid'],
        ])->assertStatus(201);

        InsurancePreAuthorization::query()
            ->where('uuid', $preAuth['uuid'])
            ->update(['valid_to' => now()->subDay()->toDateString()]);

        $expiredInvoice = $this->createIssuedInvoice();
        $this->postJson("/api/v1/insurance/claims/from-invoice/{$expiredInvoice['uuid']}", [
            'pre_authorization_uuid' => $preAuth['uuid'],
        ])->assertStatus(422)
            ->assertJsonPath('error.code', 'INSURANCE_PREAUTH_UNAVAILABLE');
    }

    public function test_closed_accounting_period_rejects_remittance_application(): void
    {
        AccountingPeriod::factory()->closed()->create([
            'company_id' => $this->company->id,
        ]);

        $payer = $this->createPayer();
        $plan = $this->createPlan($payer['uuid']);
        $this->registerPolicy($plan['uuid'], $this->patient->uuid);
        $invoice = $this->createIssuedInvoice();

        $claim = $this->postJson("/api/v1/insurance/claims/from-invoice/{$invoice['uuid']}")->assertStatus(201)->json('data');
        $claimUuid = $claim['uuid'];

        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/validate")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/submit")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/acknowledge")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/adjudicate", [
            'decision' => 'accepted',
            'lines' => [
                ['line_uuid' => $claim['lines'][0]['uuid'], 'approved_amount' => 500, 'denied_amount' => 0],
            ],
        ])->assertStatus(200);

        $remittance = $this->postJson('/api/v1/insurance/remittances', [
            'payer_uuid' => $payer['uuid'],
            'received_at' => now()->toDateString(),
            'total_amount' => 500,
        ])->assertStatus(201)->json('data');

        $this->postJson("/api/v1/insurance/remittances/{$remittance['uuid']}/apply", [
            'lines' => [
                ['claim_uuid' => $claimUuid, 'paid_amount' => 500],
            ],
        ])->assertStatus(409)
            ->assertJsonPath('error.code', 'ACCOUNTING_PERIOD_CLOSED');
    }

    public function test_policy_identifiers_masked_encrypted_and_never_logged(): void
    {
        $payer = $this->createPayer();
        $plan = $this->createPlan($payer['uuid']);

        $member = 'MEM-9001';
        $policy = $this->registerPolicy($plan['uuid'], $this->patient->uuid, [
            'member_number' => $member,
            'policy_number' => 'POL-2048',
        ]);

        $this->assertArrayNotHasKey('member_number', $policy);
        $this->assertArrayNotHasKey('policy_number', $policy);
        $this->assertSame('****9001', $policy['masked_member_number']);
        $this->assertSame('****2048', $policy['masked_policy_number']);

        $list = $this->getJson("/api/v1/insurance/patients/{$this->patient->uuid}/insurance-policies")
            ->assertStatus(200)
            ->json('data');
        $this->assertArrayNotHasKey('member_number', $list[0]);
        $this->assertSame('****9001', $list[0]['masked_member_number']);

        foreach (DB::table('audit_logs')->where('entity_uuid', $policy['uuid'])->get() as $row) {
            $this->assertStringNotContainsString($member, (string) $row->metadata);
            $this->assertStringNotContainsString('POL-2048', (string) $row->metadata);
        }

        $stored = DB::table('patient_insurance_policies')
            ->where('uuid', $policy['uuid'])
            ->value('member_number');
        $this->assertNotSame($member, $stored);
        $this->assertStringNotContainsString($member, (string) $stored);
    }

    public function test_claim_show_loads_relations_without_n1(): void
    {
        $payer = $this->createPayer();
        $plan = $this->createPlan($payer['uuid']);
        $this->registerPolicy($plan['uuid'], $this->patient->uuid);
        $invoice = $this->createIssuedInvoice();

        $claim = $this->postJson("/api/v1/insurance/claims/from-invoice/{$invoice['uuid']}")->assertStatus(201)->json('data');
        $claimUuid = $claim['uuid'];

        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/validate")->assertStatus(200);
        $this->postJson("/api/v1/insurance/claims/{$claimUuid}/submit")->assertStatus(200);

        DB::enableQueryLog();

        $this->getJson("/api/v1/insurance/claims/{$claimUuid}")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data.lines')
            ->assertJsonCount(1, 'data.submissions');

        $queryCount = count(DB::getQueryLog());
        $this->assertLessThanOrEqual(15, $queryCount);
    }
}
