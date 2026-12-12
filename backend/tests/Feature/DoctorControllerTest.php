<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\RBAC\AssignRoleAction;
use App\Enums\MembershipStatus;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Doctor;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Tenant\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DoctorControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Company $company;

    private Branch $branch;

    private TenantContext $tenantContext;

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

        $this->tenantContext = app(TenantContext::class);
        $this->tenantContext->setCompany($this->company);
        $this->tenantContext->setBranch($this->branch);

        $role = Role::factory()->create(['company_id' => $this->company->id]);
        foreach (['doctors.view', 'doctors.create', 'doctors.update', 'doctors.delete'] as $code) {
            $perm = Permission::factory()->create(compact('code'));
            $role->permissions()->attach($perm);
        }
        $membership = CompanyMembership::where('user_id', $this->user->id)->where('company_id', $this->company->id)->firstOrFail();
        $assignAction = new AssignRoleAction;
        $assignAction->execute($this->user, $membership, $role);

        $this->actingAs($this->user);
    }

    public function test_index_returns_doctors(): void
    {
        Doctor::factory()->count(3)
            ->create(['company_id' => $this->company->id])
            ->each(fn ($d) => $d->branches()->attach($this->branch->id, ['is_primary' => true]));

        $response = $this->getJson('/api/v1/doctors');

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'success', 'data', 'meta' => ['pagination'],
            ]);
        $this->assertCount(3, $response->json('data'));
    }

    public function test_index_is_scoped_to_company(): void
    {
        $otherCompany = Company::factory()->create();
        Doctor::factory()->count(5)->create(['company_id' => $otherCompany->id]);

        $response = $this->getJson('/api/v1/doctors');

        $this->assertCount(0, $response->json('data'));
    }

    public function test_store_creates_doctor(): void
    {
        $response = $this->postJson('/api/v1/doctors', [
            'name' => 'Dr. Test',
            'phone' => '+1-555-0201',
            'specialty' => 'Cardiology',
        ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true]);
        $this->assertDatabaseHas('doctors', ['name' => 'Dr. Test']);
    }

    public function test_store_returns_uuid(): void
    {
        $response = $this->postJson('/api/v1/doctors', [
            'name' => 'Dr. Test',
            'phone' => '+1-555-0201',
            'specialty' => 'Cardiology',
        ]);

        $response->assertStatus(201);
        $this->assertNotEmpty($response->json('data.uuid'));
    }

    public function test_store_validation_fails_on_missing_required(): void
    {
        $response = $this->postJson('/api/v1/doctors', []);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'error' => ['code' => 'VALIDATION_ERROR'],
            ]);
    }

    public function test_show_returns_doctor(): void
    {
        $doctor = Doctor::factory()->create(['company_id' => $this->company->id]);

        $response = $this->getJson("/api/v1/doctors/{$doctor->uuid}");

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.uuid', $doctor->uuid);
    }

    public function test_show_returns_404_for_wrong_uuid(): void
    {
        $response = $this->getJson('/api/v1/doctors/nonexistent-uuid');

        $response->assertStatus(404);
    }

    public function test_update_modifies_doctor(): void
    {
        $doctor = Doctor::factory()->create([
            'company_id' => $this->company->id,
            'name' => 'Original Name',
        ]);

        $response = $this->putJson("/api/v1/doctors/{$doctor->uuid}", [
            'name' => 'Updated Name',
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('doctors', ['name' => 'Updated Name']);
    }

    public function test_destroy_soft_deletes(): void
    {
        $doctor = Doctor::factory()->create(['company_id' => $this->company->id]);

        $response = $this->deleteJson("/api/v1/doctors/{$doctor->uuid}");

        $response->assertStatus(204);
        $this->assertSoftDeleted($doctor);
    }

    public function test_unauthenticated_access_returns_401(): void
    {
        auth()->logout();

        $response = $this->getJson('/api/v1/doctors');

        $response->assertStatus(401);
    }
}
