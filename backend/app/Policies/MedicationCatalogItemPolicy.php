<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\MedicationCatalogItem;
use App\Models\User;
use App\Services\RBAC\PermissionService;
use Illuminate\Auth\Access\HandlesAuthorization;

class MedicationCatalogItemPolicy
{
    use HandlesAuthorization;

    public function __construct(private readonly PermissionService $permissionService) {}

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'medication-catalog.view');
    }

    public function view(User $user, MedicationCatalogItem $item): bool
    {
        return $this->permissionService->hasPermission($user, 'medication-catalog.view');
    }

    public function manage(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'medication-catalog.manage');
    }

    public function manageSectors(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'medication-sectors.manage');
    }

    public function activateCompanyMedication(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'company-medications.manage');
    }
}
