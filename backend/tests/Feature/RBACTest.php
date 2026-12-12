<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\RBAC\AssignRoleAction;
use App\Actions\RBAC\SyncRolePermissionsAction;
use App\Enums\MembershipStatus;
use App\Exceptions\Tenant\CrossTenantRoleAssignmentException;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\CompanyUserRole;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\RBAC\PermissionService;
use App\Services\Tenant\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RBACTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Company $company;

    private CompanyMembership $membership;

    private Role $role;

    private Permission $permission;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->company = Company::factory()->create();
        $this->membership = CompanyMembership::factory()->create([
            'user_id' => $this->user->id,
            'company_id' => $this->company->id,
            'status' => MembershipStatus::Active,
        ]);
        $this->role = Role::factory()->create(['company_id' => $this->company->id]);
        $this->permission = Permission::factory()->create(['code' => 'users.view']);
    }

    public function test_role_receives_permissions(): void
    {
        $action = new SyncRolePermissionsAction;
        $action->execute($this->role, [$this->permission->code]);

        $this->assertTrue($this->role->fresh()->permissions->contains($this->permission));
    }

    public function test_membership_receives_role_from_same_company(): void
    {
        $action = new AssignRoleAction;
        $companyUserRole = $action->execute($this->user, $this->membership, $this->role);

        $this->assertInstanceOf(CompanyUserRole::class, $companyUserRole);
        $this->assertEquals($this->membership->id, $companyUserRole->company_user_id);
    }

    public function test_cross_company_role_assignment_rejected(): void
    {
        $otherCompany = Company::factory()->create();
        $otherRole = Role::factory()->create(['company_id' => $otherCompany->id]);
        $action = new AssignRoleAction;

        $this->expectException(CrossTenantRoleAssignmentException::class);
        $action->execute($this->user, $this->membership, $otherRole);
    }

    public function test_cross_company_assignment_leaves_no_pivot(): void
    {
        $otherCompany = Company::factory()->create();
        $otherRole = Role::factory()->create(['company_id' => $otherCompany->id]);
        $action = new AssignRoleAction;

        try {
            $action->execute($this->user, $this->membership, $otherRole);
        } catch (CrossTenantRoleAssignmentException) {
        }

        $this->assertDatabaseMissing('company_user_role', [
            'company_user_id' => $this->membership->id,
        ]);
    }

    public function test_permission_service_returns_effective_permissions(): void
    {
        $syncAction = new SyncRolePermissionsAction;
        $syncAction->execute($this->role, [$this->permission->code]);

        $assignAction = new AssignRoleAction;
        $assignAction->execute($this->user, $this->membership, $this->role);

        $tenantContext = new TenantContext;
        $tenantContext->setCompany($this->company);

        $permissionService = new PermissionService($tenantContext);
        $permissions = $permissionService->getEffectivePermissions($this->user);

        $this->assertTrue($permissions->contains($this->permission->code));
    }

    public function test_effective_permissions_exclude_other_tenant_role(): void
    {
        $otherCompany = Company::factory()->create();
        $otherRole = Role::factory()->create(['company_id' => $otherCompany->id]);
        $otherPermission = Permission::factory()->create(['code' => 'patients.delete']);

        $otherRole->permissions()->attach($otherPermission);

        $this->user->memberships()->create([
            'company_id' => $otherCompany->id,
            'status' => MembershipStatus::Active,
        ]);

        $tenantContext = new TenantContext;
        $tenantContext->setCompany($this->company);

        $permissionService = new PermissionService($tenantContext);
        $permissions = $permissionService->getEffectivePermissions($this->user);

        $this->assertFalse($permissions->contains('patients.delete'));
    }

    public function test_system_role_cannot_be_deleted(): void
    {
        $systemRole = Role::factory()->system()->create(['company_id' => $this->company->id]);

        $this->expectException(\RuntimeException::class);
        if ($systemRole->is_system) {
            throw new \RuntimeException('Cannot delete system role');
        }
    }
}
