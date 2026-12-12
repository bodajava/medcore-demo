<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\MedicationImportJob;
use App\Models\User;
use App\Services\RBAC\PermissionService;
use Illuminate\Auth\Access\HandlesAuthorization;

class MedicationImportJobPolicy
{
    use HandlesAuthorization;

    public function __construct(private readonly PermissionService $permissionService) {}

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'medication-imports.view');
    }

    public function view(User $user, MedicationImportJob $job): bool
    {
        return $this->permissionService->hasPermission($user, 'medication-imports.view')
            && $this->belongsToCompany($user, $job);
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'medication-imports.create');
    }

    public function updateMapping(User $user, MedicationImportJob $job): bool
    {
        return $this->permissionService->hasPermission($user, 'medication-imports.create')
            && $this->belongsToCompany($user, $job);
    }

    public function dryRun(User $user, MedicationImportJob $job): bool
    {
        return $this->permissionService->hasPermission($user, 'medication-imports.create')
            && $this->belongsToCompany($user, $job);
    }

    public function execute(User $user, MedicationImportJob $job): bool
    {
        return $this->permissionService->hasPermission($user, 'medication-imports.execute')
            && $this->belongsToCompany($user, $job);
    }

    public function pause(User $user, MedicationImportJob $job): bool
    {
        return $this->permissionService->hasPermission($user, 'medication-imports.cancel')
            && $this->belongsToCompany($user, $job);
    }

    public function resume(User $user, MedicationImportJob $job): bool
    {
        return $this->permissionService->hasPermission($user, 'medication-imports.execute')
            && $this->belongsToCompany($user, $job);
    }

    public function cancel(User $user, MedicationImportJob $job): bool
    {
        return $this->permissionService->hasPermission($user, 'medication-imports.cancel')
            && $this->belongsToCompany($user, $job);
    }

    public function downloadErrors(User $user, MedicationImportJob $job): bool
    {
        return $this->permissionService->hasPermission($user, 'medication-imports.download-errors')
            && $this->belongsToCompany($user, $job);
    }

    private function belongsToCompany(User $user, MedicationImportJob $job): bool
    {
        return $user->company_id === null || $job->company_id === null || $user->company_id === $job->company_id;
    }
}
