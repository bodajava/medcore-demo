<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Services\RBAC\PermissionService;
use Illuminate\Auth\Access\HandlesAuthorization;

class AppointmentPolicy
{
    use HandlesAuthorization;

    public function __construct(private readonly PermissionService $permissionService) {}

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'appointments.view');
    }

    public function view(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'appointments.view');
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'appointments.create');
    }

    public function update(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'appointments.update');
    }

    public function cancel(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'appointments.cancel');
    }

    public function checkIn(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'appointments.check_in');
    }

    public function complete(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'appointments.complete');
    }
}
