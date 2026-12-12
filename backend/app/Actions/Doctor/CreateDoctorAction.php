<?php

declare(strict_types=1);

namespace App\Actions\Doctor;

use App\Models\Doctor;
use App\Models\User;
use App\Services\Tenant\TenantService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateDoctorAction
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function execute(array $data, User $user): Doctor
    {
        $companyId = $this->tenantService->activeCompanyId();

        return DB::transaction(function () use ($data, $companyId) {
            $data['company_id'] = $companyId;
            $data['uuid'] = (string) Str::uuid();

            return Doctor::query()->create($data);
        });
    }
}
