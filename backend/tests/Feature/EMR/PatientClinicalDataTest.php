<?php

declare(strict_types=1);

namespace Tests\Feature\EMR;

use App\Actions\RBAC\AssignRoleAction;
use App\Enums\MembershipStatus;
use App\Models\AuditLog;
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

class PatientClinicalDataTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Company $companyA;

    private Company $companyB;

    private Branch $branchA;

    private Branch $branchB;

    private TenantContext $tenantContext;

    private Patient $patientA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->companyA = Company::factory()->create(['code' => 'CL-A', 'name' => 'Clinical A']);
        $this->companyB = Company::factory()->create(['code' => 'CL-B', 'name' => 'Clinical B']);

        $this->branchA = Branch::factory()->create([
            'company_id' => $this->companyA->id,
            'is_main' => true,
            'code' => 'CL-BR-A',
        ]);
        $this->branchB = Branch::factory()->create([
            'company_id' => $this->companyB->id,
            'is_main' => true,
            'code' => 'CL-BR-B',
        ]);

        CompanyMembership::factory()->create([
            'user_id' => $this->user->id,
            'company_id' => $this->companyA->id,
            'status' => MembershipStatus::Active,
            'is_owner' => true,
        ]);

        CompanyMembership::factory()->create([
            'user_id' => $this->user->id,
            'company_id' => $this->companyB->id,
            'status' => MembershipStatus::Active,
            'is_owner' => true,
        ]);

        $this->tenantContext = app(TenantContext::class);
        $this->tenantContext->setCompany($this->companyA);
        $this->tenantContext->setBranch($this->branchA);

        $codes = [
            'encounters.view',
            'patient-allergies.manage',
            'patient-conditions.manage',
        ];

        $this->setUpPermissions($this->companyA, $codes);
        $this->setUpPermissions($this->companyB, $codes);

        $this->patientA = Patient::factory()->create(['company_id' => $this->companyA->id]);

        $this->actingAs($this->user);
    }

    private function setUpPermissions(Company $company, array $codes): void
    {
        $role = Role::factory()->create(['company_id' => $company->id]);
        foreach ($codes as $code) {
            $perm = Permission::firstOrCreate(
                ['code' => $code],
                ['name' => $code, 'module' => 'emr', 'description' => $code],
            );
            $role->permissions()->attach($perm);
        }
        $membership = CompanyMembership::where('user_id', $this->user->id)
            ->where('company_id', $company->id)
            ->firstOrFail();
        (new AssignRoleAction)->execute($this->user, $membership, $role);
    }

    public function test_record_and_list_allergies(): void
    {
        $response = $this->postJson("/api/v1/patients/{$this->patientA->uuid}/allergies", [
            'substance' => 'Penicillin',
            'reaction' => 'Rash',
            'severity' => 'moderate',
        ]);

        $response->assertStatus(201);
        $this->assertSame('Penicillin', $response->json('data.substance'));
        $this->assertSame('moderate', $response->json('data.severity'));
        $this->assertSame('active', $response->json('data.status'));

        $index = $this->getJson("/api/v1/patients/{$this->patientA->uuid}/allergies");
        $index->assertStatus(200);
        $this->assertCount(1, $index->json('data'));
    }

    public function test_duplicate_allergy_substance_updates_existing(): void
    {
        $this->postJson("/api/v1/patients/{$this->patientA->uuid}/allergies", [
            'substance' => 'Penicillin',
            'severity' => 'mild',
        ])->assertStatus(201);

        $response = $this->postJson("/api/v1/patients/{$this->patientA->uuid}/allergies", [
            'substance' => 'Penicillin',
            'severity' => 'life_threatening',
            'reaction' => 'Anaphylaxis',
        ]);

        $response->assertStatus(201);
        $this->assertSame('life_threatening', $response->json('data.severity'));

        $index = $this->getJson("/api/v1/patients/{$this->patientA->uuid}/allergies");
        $this->assertCount(1, $index->json('data'));
    }

    public function test_update_allergy_status(): void
    {
        $created = $this->postJson("/api/v1/patients/{$this->patientA->uuid}/allergies", [
            'substance' => 'Latex',
        ]);
        $id = $created->json('data.id');

        $response = $this->putJson("/api/v1/patients/{$this->patientA->uuid}/allergies/{$id}", [
            'status' => 'resolved',
        ]);

        $response->assertStatus(200);
        $this->assertSame('resolved', $response->json('data.status'));
    }

    public function test_record_and_update_chronic_conditions(): void
    {
        $response = $this->postJson("/api/v1/patients/{$this->patientA->uuid}/conditions", [
            'name' => 'Hypertension',
            'code' => 'I10',
            'coding_system' => 'ICD-10',
        ]);

        $response->assertStatus(201);
        $this->assertSame('Hypertension', $response->json('data.name'));
        $this->assertSame('active', $response->json('data.status'));

        $id = $response->json('data.id');

        $update = $this->putJson("/api/v1/patients/{$this->patientA->uuid}/conditions/{$id}", [
            'status' => 'controlled',
            'notes' => 'On medication',
        ]);

        $update->assertStatus(200);
        $this->assertSame('controlled', $update->json('data.status'));
    }

    public function test_duplicate_condition_name_updates_existing(): void
    {
        $this->postJson("/api/v1/patients/{$this->patientA->uuid}/conditions", [
            'name' => 'Asthma',
        ])->assertStatus(201);

        $response = $this->postJson("/api/v1/patients/{$this->patientA->uuid}/conditions", [
            'name' => 'Asthma',
            'status' => 'controlled',
        ]);

        $response->assertStatus(201);
        $this->assertSame('controlled', $response->json('data.status'));

        $index = $this->getJson("/api/v1/patients/{$this->patientA->uuid}/conditions");
        $this->assertCount(1, $index->json('data'));
    }

    public function test_cross_tenant_patient_is_isolated(): void
    {
        $patientB = Patient::factory()->create(['company_id' => $this->companyB->id]);

        $this->postJson("/api/v1/patients/{$patientB->uuid}/allergies", [
            'substance' => 'Sulfa',
        ])->assertStatus(404);

        $this->tenantContext->setCompany($this->companyB);
        $this->tenantContext->setBranch($this->branchB);

        $this->postJson("/api/v1/patients/{$patientB->uuid}/allergies", [
            'substance' => 'Sulfa',
        ])->assertStatus(201);
    }

    public function test_allergy_cannot_be_updated_via_other_company_context(): void
    {
        $created = $this->postJson("/api/v1/patients/{$this->patientA->uuid}/allergies", [
            'substance' => 'Peanuts',
        ]);
        $id = $created->json('data.id');

        $this->tenantContext->setCompany($this->companyB);
        $this->tenantContext->setBranch($this->branchB);

        $this->putJson("/api/v1/patients/{$this->patientA->uuid}/allergies/{$id}", [
            'status' => 'resolved',
        ])->assertStatus(404);
    }

    public function test_timeline_merges_and_sorts_entries(): void
    {
        $this->postJson("/api/v1/patients/{$this->patientA->uuid}/allergies", [
            'substance' => 'Penicillin',
            'severity' => 'moderate',
        ])->assertStatus(201);

        $this->postJson("/api/v1/patients/{$this->patientA->uuid}/conditions", [
            'name' => 'Hypertension',
        ])->assertStatus(201);

        $response = $this->getJson("/api/v1/patients/{$this->patientA->uuid}/timeline");

        $response->assertStatus(200);
        $types = collect($response->json('data'))->pluck('type')->all();
        $this->assertContains('allergy', $types);
        $this->assertContains('chronic_condition', $types);

        $timestamps = collect($response->json('data'))->pluck('timestamp')->all();
        $sorted = $timestamps;
        sort($sorted);
        $this->assertSame(array_reverse($sorted), $timestamps);

        $allergy = collect($response->json('data'))->firstWhere('type', 'allergy');
        $this->assertSame('Penicillin', $allergy['subtitle']);
        $this->assertSame('moderate', $allergy['metadata']['severity']);
    }

    public function test_clinical_data_changes_are_audited(): void
    {
        $this->postJson("/api/v1/patients/{$this->patientA->uuid}/allergies", [
            'substance' => 'Aspirin',
        ])->assertStatus(201);

        $this->postJson("/api/v1/patients/{$this->patientA->uuid}/conditions", [
            'name' => 'COPD',
        ])->assertStatus(201);

        $audits = AuditLog::query()->orderBy('id')->get();

        $this->assertSame(['emr.allergy_created', 'emr.condition_created'], $audits->pluck('action')->all());
        $this->assertSame('Aspirin', $audits[0]->metadata['substance']);
        $this->assertSame('COPD', $audits[1]->metadata['name']);
    }
}
