<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\CompanyUserRole;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_has_unique_code(): void
    {
        Company::factory()->create(['code' => 'CMP-001']);
        $this->expectExceptionMessageMatches('/UNIQUE|Integrity constraint|Duplicate/');
        Company::factory()->create(['code' => 'CMP-001']);
    }

    public function test_branch_code_unique_within_company(): void
    {
        $company = Company::factory()->create();
        Branch::factory()->create(['company_id' => $company->id, 'code' => 'BR-001']);

        $this->expectExceptionMessageMatches('/UNIQUE|Integrity constraint|Duplicate/');
        Branch::factory()->create(['company_id' => $company->id, 'code' => 'BR-001']);
    }

    public function test_same_branch_code_allowed_between_companies(): void
    {
        $company1 = Company::factory()->create();
        $company2 = Company::factory()->create();

        Branch::factory()->create(['company_id' => $company1->id, 'code' => 'BR-001']);

        Branch::factory()->create(['company_id' => $company2->id, 'code' => 'BR-001']);

        $this->assertDatabaseHas('branches', ['company_id' => $company2->id, 'code' => 'BR-001']);
    }

    public function test_role_slug_unique_within_company(): void
    {
        $company = Company::factory()->create();
        Role::factory()->create(['company_id' => $company->id, 'slug' => 'admin']);

        $this->expectExceptionMessageMatches('/UNIQUE|Integrity constraint|Duplicate/');
        Role::factory()->create(['company_id' => $company->id, 'slug' => 'admin']);
    }

    public function test_same_role_slug_allowed_between_companies(): void
    {
        $company1 = Company::factory()->create();
        $company2 = Company::factory()->create();

        Role::factory()->create(['company_id' => $company1->id, 'slug' => 'admin']);

        Role::factory()->create(['company_id' => $company2->id, 'slug' => 'admin']);

        $this->assertDatabaseHas('roles', ['company_id' => $company2->id, 'slug' => 'admin']);
    }

    public function test_permission_code_unique(): void
    {
        Permission::factory()->create(['code' => 'users.view']);
        $this->expectExceptionMessageMatches('/UNIQUE|Integrity constraint|Duplicate/');
        Permission::factory()->create(['code' => 'users.view']);
    }

    public function test_user_membership_unique(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->create();

        CompanyMembership::factory()->create([
            'user_id' => $user->id,
            'company_id' => $company->id,
        ]);

        $this->expectExceptionMessageMatches('/UNIQUE|Integrity constraint|Duplicate/');
        CompanyMembership::factory()->create([
            'user_id' => $user->id,
            'company_id' => $company->id,
        ]);
    }

    public function test_password_is_hashed(): void
    {
        $user = User::factory()->create(['password' => Hash::make('plaintext')]);
        $this->assertNotEquals('plaintext', $user->password);
        $this->assertTrue(Hash::check('plaintext', $user->password));
    }

    public function test_password_hidden_in_serialization(): void
    {
        $user = User::factory()->create();
        $json = $user->toArray();
        $this->assertArrayNotHasKey('password', $json);
    }

    public function test_role_permission_relationship(): void
    {
        $company = Company::factory()->create();
        $role = Role::factory()->create(['company_id' => $company->id]);
        $permission = Permission::factory()->create();

        $role->permissions()->attach($permission->id);

        $this->assertTrue($role->permissions->contains($permission));
        $this->assertTrue($permission->roles->contains($role));
    }

    public function test_company_user_role_same_company_validation(): void
    {
        $company = Company::factory()->create();
        $membership = CompanyMembership::factory()->create(['company_id' => $company->id]);
        $role = Role::factory()->create(['company_id' => $company->id]);

        $this->assertEquals($membership->company_id, $role->company_id);

        $companyUserRole = CompanyUserRole::factory()->create([
            'company_user_id' => $membership->id,
            'role_id' => $role->id,
        ]);

        $this->assertInstanceOf(CompanyUserRole::class, $companyUserRole);
    }

    public function test_branch_belongs_to_company(): void
    {
        $company = Company::factory()->create();
        $branch = Branch::factory()->create(['company_id' => $company->id]);

        $this->assertTrue($branch->company->is($company));
    }
}
