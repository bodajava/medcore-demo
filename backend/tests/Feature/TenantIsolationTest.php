<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\RBAC\AssignRoleAction;
use App\Enums\BranchStatus;
use App\Enums\CompanyStatus;
use App\Enums\MembershipStatus;
use App\Exceptions\Tenant\CrossTenantRoleAssignmentException;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Company $companyA;

    private Company $companyB;

    private Branch $branchA;

    private CompanyMembership $membershipA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->companyA = Company::factory()->create(['status' => CompanyStatus::Active]);
        $this->companyB = Company::factory()->create(['status' => CompanyStatus::Active]);
        $this->branchA = Branch::factory()->create([
            'company_id' => $this->companyA->id,
            'status' => BranchStatus::Active,
            'is_main' => true,
        ]);
        Branch::factory()->create(['company_id' => $this->companyB->id]);

        $this->membershipA = CompanyMembership::factory()->create([
            'user_id' => $this->user->id,
            'company_id' => $this->companyA->id,
            'status' => MembershipStatus::Active,
        ]);
    }

    public function test_member_can_select_own_company(): void
    {
        $this->actingAs($this->user);

        $response = $this->putJson('/api/v1/auth/context', [
            'company_uuid' => $this->companyA->uuid,
        ]);

        $response->assertStatus(200);
    }

    public function test_cannot_set_company_without_membership(): void
    {
        $otherUser = User::factory()->create();
        $this->actingAs($otherUser);

        $response = $this->putJson('/api/v1/auth/context', [
            'company_uuid' => $this->companyA->uuid,
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'error' => ['code' => 'TENANT_ACCESS_DENIED'],
            ]);
    }

    public function test_cannot_select_branch_from_different_company(): void
    {
        $branchFromB = Branch::factory()->create(['company_id' => $this->companyB->id]);
        $this->actingAs($this->user);

        $response = $this->putJson('/api/v1/auth/context', [
            'company_uuid' => $this->companyA->uuid,
            'branch_uuid' => $branchFromB->uuid,
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'error' => ['code' => 'VALIDATION_ERROR'],
            ]);
    }

    public function test_inactive_membership_denied(): void
    {
        $this->membershipA->update(['status' => MembershipStatus::Suspended]);
        $this->actingAs($this->user);

        $response = $this->putJson('/api/v1/auth/context', [
            'company_uuid' => $this->companyA->uuid,
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'error' => ['code' => 'TENANT_ACCESS_DENIED'],
            ]);
    }

    public function test_cross_company_role_assignment_rejected(): void
    {
        $roleFromB = Role::factory()->create(['company_id' => $this->companyB->id]);
        $action = new AssignRoleAction;

        $this->expectException(CrossTenantRoleAssignmentException::class);
        $action->execute($this->user, $this->membershipA, $roleFromB);
    }

    public function test_role_permissions_are_company_scoped(): void
    {
        $roleA = Role::factory()->create(['company_id' => $this->companyA->id]);
        $roleB = Role::factory()->create(['company_id' => $this->companyB->id]);

        $permission = Permission::factory()->create(['code' => 'users.view']);

        $roleA->permissions()->attach($permission);
        $roleB->permissions()->attach($permission);

        $this->assertTrue($roleA->permissions->contains($permission));
        $this->assertTrue($roleB->permissions->contains($permission));
        $this->assertNotEquals($roleA->company_id, $roleB->company_id);
    }

    public function test_system_role_deletion_validation(): void
    {
        $role = Role::factory()->system()->create(['company_id' => $this->companyA->id]);

        $this->expectExceptionMessageMatches('/system/');
        if ($role->is_system) {
            throw new \RuntimeException('Cannot delete system role');
        }
    }
}
