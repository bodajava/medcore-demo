<?php

declare(strict_types=1);

namespace App\Actions\Doctor;

use App\Exceptions\Tenant\TenantAccessDeniedException;
use App\Models\Doctor;
use App\Models\User;
use App\Services\Tenant\TenantService;

class UpdateDoctorAction
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function execute(Doctor $doctor, array $data, User $user): Doctor
    {
        if ($doctor->company_id !== $this->tenantService->activeCompanyId()) {
            throw new TenantAccessDeniedException;
        }
        $doctor->update($data);

        return $doctor->fresh();
    }
}
