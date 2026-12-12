<?php

declare(strict_types=1);

namespace App\Actions\Patient;

use App\Exceptions\Tenant\TenantAccessDeniedException;
use App\Models\Patient;
use App\Models\User;
use App\Services\Tenant\TenantService;

class UpdatePatientAction
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function execute(Patient $patient, array $data, User $user): Patient
    {
        if ($patient->company_id !== $this->tenantService->activeCompanyId()) {
            throw new TenantAccessDeniedException;
        }
        $patient->update($data);

        return $patient->fresh();
    }
}
