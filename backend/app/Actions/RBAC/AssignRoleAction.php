<?php

declare(strict_types=1);

namespace App\Actions\RBAC;

use App\Exceptions\Tenant\CrossTenantRoleAssignmentException;
use App\Models\CompanyMembership;
use App\Models\CompanyUserRole;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AssignRoleAction
{
    public function execute(User $user, CompanyMembership $membership, Role $role): CompanyUserRole
    {
        if ($membership->company_id !== $role->company_id) {
            throw new CrossTenantRoleAssignmentException;
        }

        if ($membership->user_id !== $user->id) {
            throw new \InvalidArgumentException('Membership does not belong to this user.');
        }

        return DB::transaction(function () use ($membership, $role) {
            return CompanyUserRole::query()->create([
                'company_user_id' => $membership->id,
                'role_id' => $role->id,
            ]);
        });
    }

    public function revoke(CompanyUserRole $assignment): void
    {
        if ($assignment->role->is_system) {
            throw new \RuntimeException('System roles cannot be revoked.');
        }

        $assignment->delete();
    }
}
