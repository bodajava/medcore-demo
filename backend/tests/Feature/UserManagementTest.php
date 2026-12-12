<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\RBAC\AssignRoleAction;
use App\Enums\MembershipStatus;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Tenant\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private Branch $branch;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->company = Company::factory()->create();
        $this->branch = Branch::factory()->create(['company_id' => $this->company->id]);
        $this->admin = User::factory()->create();
        $membership = CompanyMembership::factory()->create(['company_id' => $this->company->id, 'user_id' => $this->admin->id, 'status' => MembershipStatus::Active]);
        $role = Role::factory()->create(['company_id' => $this->company->id, 'slug' => 'admin']);
        foreach (['users.view', 'users.create', 'users.update', 'users.delete'] as $code) {
            $permission = Permission::factory()->create(['code' => $code]);
            $role->permissions()->attach($permission);
        }
        (new AssignRoleAction)->execute($this->admin, $membership, $role);
        app(TenantContext::class)->setCompany($this->company);
        app(TenantContext::class)->setBranch($this->branch);
    }

    private function actingAdmin(): self
    {
        return $this->actingAs($this->admin)->withHeaders(['X-Company-ID' => $this->company->uuid, 'X-Branch-ID' => $this->branch->uuid]);
    }

    public function test_authorized_admin_can_create_list_update_and_delete_doctor_account(): void
    {
        $response = $this->actingAdmin()->postJson('/api/v1/users', [
            'name' => 'Portal Doctor', 'email' => 'doctor@example.test', 'phone' => '+201000000050',
            'password' => 'SecureDoctor123', 'role' => 'doctor', 'specialty' => 'Cardiology', 'license_number' => 'LIC-100',
        ])->assertCreated()->assertJsonPath('data.role', 'doctor');

        $uuid = $response->json('data.uuid');
        $this->assertDatabaseHas('doctors', ['email' => 'doctor@example.test', 'specialty' => 'Cardiology', 'license_number' => 'LIC-100']);
        $this->assertDatabaseHas('doctor_branch', ['branch_id' => $this->branch->id]);
        $this->actingAdmin()->getJson('/api/v1/users')->assertOk()->assertJsonFragment(['email' => 'doctor@example.test']);
        $this->actingAdmin()->putJson('/api/v1/users/'.$uuid, ['name' => 'Updated Doctor', 'role' => 'doctor', 'specialty' => 'Neurology', 'license_number' => 'LIC-101'])->assertOk();
        $this->assertDatabaseHas('doctors', ['specialty' => 'Neurology', 'license_number' => 'LIC-101']);
        $this->actingAdmin()->deleteJson('/api/v1/users/'.$uuid)->assertOk();
        $this->assertSoftDeleted('users', ['uuid' => $uuid]);
    }

    public function test_user_without_permission_cannot_manage_accounts(): void
    {
        $user = User::factory()->create();
        CompanyMembership::factory()->create(['company_id' => $this->company->id, 'user_id' => $user->id, 'status' => MembershipStatus::Active]);
        $this->actingAs($user)->withHeaders(['X-Company-ID' => $this->company->uuid, 'X-Branch-ID' => $this->branch->uuid])
            ->postJson('/api/v1/users', ['name' => 'Blocked', 'email' => 'blocked@example.test', 'password' => 'SecureUser123', 'role' => 'staff'])
            ->assertForbidden();
    }
}
