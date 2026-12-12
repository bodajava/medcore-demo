<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\RBAC\AssignRoleAction;
use App\Enums\MembershipStatus;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Tenant\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClinicalTenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Company $companyA;

    private Company $companyB;

    private Branch $branchA;

    private Branch $branchB;

    private TenantContext $tenantContext;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->companyA = Company::factory()->create(['code' => 'CMP-A', 'name' => 'Company A']);
        $this->companyB = Company::factory()->create(['code' => 'CMP-B', 'name' => 'Company B']);

        $this->branchA = Branch::factory()->create([
            'company_id' => $this->companyA->id,
            'is_main' => true,
            'code' => 'BR-A',
        ]);
        $this->branchB = Branch::factory()->create([
            'company_id' => $this->companyB->id,
            'is_main' => true,
            'code' => 'BR-B',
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

        $this->setUpPermissions($this->companyA, [
            'patients.view', 'patients.create', 'patients.update', 'patients.delete',
            'doctors.view', 'doctors.create', 'doctors.update', 'doctors.delete',
            'appointments.view', 'appointments.create', 'appointments.update',
            'appointments.cancel', 'appointments.check_in', 'appointments.complete',
        ]);

        $this->setUpPermissions($this->companyB, [
            'patients.view', 'patients.create', 'patients.update', 'patients.delete',
            'doctors.view', 'doctors.create', 'doctors.update', 'doctors.delete',
            'appointments.view', 'appointments.create', 'appointments.update',
            'appointments.cancel', 'appointments.check_in', 'appointments.complete',
        ]);

        $this->actingAs($this->user);
    }

    private function setUpPermissions(Company $company, array $codes): void
    {
        $role = Role::factory()->create(['company_id' => $company->id]);
        foreach ($codes as $code) {
            $perm = Permission::firstOrCreate(
                ['code' => $code],
                ['name' => $code, 'module' => 'clinical', 'description' => $code],
            );
            $role->permissions()->attach($perm);
        }
        $membership = CompanyMembership::where('user_id', $this->user->id)
            ->where('company_id', $company->id)
            ->firstOrFail();
        $assignAction = new AssignRoleAction;
        $assignAction->execute($this->user, $membership, $role);
    }

    public function test_company_a_index_does_not_return_company_b(): void
    {
        Patient::factory()->count(3)->create(['company_id' => $this->companyA->id]);
        Patient::factory()->count(5)->create(['company_id' => $this->companyB->id]);

        $response = $this->getJson('/api/v1/patients');

        $response->assertStatus(200);
        $this->assertCount(3, $response->json('data'));
    }

    public function test_company_b_index_does_not_return_company_a(): void
    {
        Patient::factory()->count(3)->create(['company_id' => $this->companyA->id]);
        Patient::factory()->count(5)->create(['company_id' => $this->companyB->id]);

        $this->tenantContext->setCompany($this->companyB);
        $this->tenantContext->setBranch($this->branchB);

        $response = $this->getJson('/api/v1/patients');

        $response->assertStatus(200);
        $this->assertCount(5, $response->json('data'));
    }

    public function test_patient_uuid_from_company_b_is_not_accessible_from_company_a(): void
    {
        $patientB = Patient::factory()->create(['company_id' => $this->companyB->id]);

        $response = $this->getJson("/api/v1/patients/{$patientB->uuid}");

        $response->assertStatus(404);
    }

    public function test_doctor_uuid_from_company_b_is_not_accessible_from_company_a(): void
    {
        $doctorB = Doctor::factory()->create(['company_id' => $this->companyB->id]);

        $response = $this->getJson("/api/v1/doctors/{$doctorB->uuid}");

        $response->assertStatus(404);
    }

    public function test_appointment_uuid_from_company_b_is_not_accessible_from_company_a(): void
    {
        $patientB = Patient::factory()->create(['company_id' => $this->companyB->id]);
        $doctorB = Doctor::factory()->create(['company_id' => $this->companyB->id]);
        $appointmentB = Appointment::factory()->create([
            'company_id' => $this->companyB->id,
            'patient_id' => $patientB->id,
            'doctor_id' => $doctorB->id,
            'branch_id' => $this->branchB->id,
        ]);

        $response = $this->getJson("/api/v1/appointments/{$appointmentB->uuid}");

        $response->assertStatus(404);
    }

    public function test_active_company_matters_not_membership_order(): void
    {
        $patientA = Patient::factory()->create(['company_id' => $this->companyA->id]);

        $response = $this->getJson("/api/v1/patients/{$patientA->uuid}");
        $response->assertStatus(200);

        $this->tenantContext->setCompany($this->companyB);
        $this->tenantContext->setBranch($this->branchB);

        $response = $this->getJson("/api/v1/patients/{$patientA->uuid}");
        $response->assertStatus(404);
    }

    public function test_switching_context_changes_results(): void
    {
        Patient::factory()->create(['company_id' => $this->companyA->id, 'name' => 'Patient-A']);
        Patient::factory()->create(['company_id' => $this->companyB->id, 'name' => 'Patient-B']);

        $response = $this->getJson('/api/v1/patients');
        $response->assertStatus(200);
        $names = collect($response->json('data'))->pluck('name');
        $this->assertContains('Patient-A', $names);
        $this->assertNotContains('Patient-B', $names);

        $this->tenantContext->setCompany($this->companyB);
        $this->tenantContext->setBranch($this->branchB);

        $response = $this->getJson('/api/v1/patients');
        $response->assertStatus(200);
        $names = collect($response->json('data'))->pluck('name');
        $this->assertContains('Patient-B', $names);
        $this->assertNotContains('Patient-A', $names);
    }

    public function test_active_branch_filters_doctors(): void
    {
        Doctor::factory()->create(['company_id' => $this->companyA->id, 'name' => 'Dr-A-Branch'])
            ->branches()->attach($this->branchA->id, ['is_primary' => true]);
        Doctor::factory()->create(['company_id' => $this->companyA->id, 'name' => 'Dr-A-NoBranch']);

        $response = $this->getJson('/api/v1/doctors');
        $response->assertStatus(200);
        $names = collect($response->json('data'))->pluck('name');
        $this->assertContains('Dr-A-Branch', $names);
        $this->assertNotContains('Dr-A-NoBranch', $names);
    }

    public function test_missing_context_returns_409(): void
    {
        $this->tenantContext->clear();

        $response = $this->getJson('/api/v1/patients');

        $response->assertStatus(409)
            ->assertJson([
                'success' => false,
                'error' => ['code' => 'TENANT_CONTEXT_REQUIRED'],
            ]);
    }

    public function test_missing_permission_returns_403(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->create();
        $branch = Branch::factory()->create(['company_id' => $company->id]);
        CompanyMembership::factory()->create([
            'user_id' => $user->id,
            'company_id' => $company->id,
            'status' => MembershipStatus::Active,
            'is_owner' => true,
        ]);
        $ctx = app(TenantContext::class);
        $ctx->setCompany($company);
        $ctx->setBranch($branch);

        $this->actingAs($user);
        $response = $this->getJson('/api/v1/patients');

        $response->assertStatus(403);
    }

    public function test_cross_tenant_create_patient_denied(): void
    {
        Patient::factory()->create(['company_id' => $this->companyB->id, 'name' => 'Existing-B']);

        $response = $this->postJson('/api/v1/patients', [
            'name' => 'New Patient',
            'phone' => '+1-555-9999',
            'gender' => 'male',
        ]);

        $response->assertStatus(201);
        $fresh = Patient::where('name', 'New Patient')->first();
        $this->assertNotNull($fresh);
        $this->assertEquals($this->companyA->id, $fresh->company_id);
    }

    public function test_inaccessible_branch_denied(): void
    {
        $user2 = User::factory()->create();
        CompanyMembership::factory()->create([
            'user_id' => $user2->id,
            'company_id' => $this->companyA->id,
            'status' => MembershipStatus::Active,
            'is_owner' => false,
        ]);
        $ctx = app(TenantContext::class);
        $ctx->setCompany($this->companyA);
        $ctx->setBranch($this->branchA);

        $this->actingAs($user2);
        $response = $this->getJson('/api/v1/patients');
        $response->assertStatus(403);
    }

    public function test_appointment_patient_doctor_branch_from_same_company(): void
    {
        $patientB = Patient::factory()->create(['company_id' => $this->companyB->id]);
        $doctorB = Doctor::factory()->create(['company_id' => $this->companyB->id]);

        $response = $this->postJson('/api/v1/appointments', [
            'patient_uuid' => $patientB->uuid,
            'doctor_uuid' => $doctorB->uuid,
            'branch_uuid' => $this->branchB->uuid,
            'appointment_date' => '2026-08-15',
            'start_at' => '09:00',
            'end_at' => '09:30',
        ]);

        $response->assertStatus(422);
    }

    public function test_appointment_index_scoped_to_branch(): void
    {
        $patientA = Patient::factory()->create(['company_id' => $this->companyA->id]);
        $doctorA = Doctor::factory()->create(['company_id' => $this->companyA->id]);
        $doctorA->branches()->attach($this->branchA->id, ['is_primary' => true]);

        $otherBranch = Branch::factory()->create(['company_id' => $this->companyA->id, 'code' => 'BR-A2']);

        Appointment::factory()->create([
            'company_id' => $this->companyA->id,
            'patient_id' => $patientA->id,
            'doctor_id' => $doctorA->id,
            'branch_id' => $this->branchA->id,
        ]);
        Appointment::factory()->create([
            'company_id' => $this->companyA->id,
            'patient_id' => $patientA->id,
            'doctor_id' => $doctorA->id,
            'branch_id' => $otherBranch->id,
        ]);

        $response = $this->getJson('/api/v1/appointments');
        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
    }
}
