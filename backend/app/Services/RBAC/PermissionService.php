<?php

declare(strict_types=1);

namespace App\Services\RBAC;

use App\Models\CompanyMembership;
use App\Models\Permission;
use App\Models\User;
use App\Services\Tenant\TenantContext;
use Illuminate\Support\Collection;

class PermissionService
{
    public function __construct(
        private readonly TenantContext $tenantContext
    ) {}

    public function getEffectivePermissions(User $user): Collection
    {
        $companyUuid = $this->tenantContext->getCompanyUuid();
        if ($companyUuid === null) {
            return new Collection;
        }

        $membership = CompanyMembership::query()
            ->where('user_id', $user->id)
            ->whereHas('company', fn ($q) => $q->where('uuid', $companyUuid))
            ->first();

        if ($membership === null) {
            return new Collection;
        }

        return Permission::query()
            ->whereIn('id', function ($query) use ($membership) {
                $query->select('permission_id')
                    ->from('permission_role')
                    ->whereIn('role_id', function ($q) use ($membership) {
                        $q->select('role_id')
                            ->from('company_user_role')
                            ->where('company_user_id', $membership->id);
                    });
            })
            ->pluck('code');
    }

    public function hasPermission(User $user, string $permissionCode): bool
    {
        return $this->getEffectivePermissions($user)->contains($permissionCode);
    }

    public function hasAnyPermission(User $user, array $permissionCodes): bool
    {
        return $this->getEffectivePermissions($user)->intersect($permissionCodes)->isNotEmpty();
    }
}
