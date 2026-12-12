<?php

declare(strict_types=1);

namespace App\Actions\Patient;

use App\Models\Patient;
use App\Models\User;
use App\Services\Tenant\TenantService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreatePatientAction
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function execute(array $data, User $user): Patient
    {
        $companyId = $this->tenantService->activeCompanyId();

        return DB::transaction(function () use ($data, $companyId) {
            $data['company_id'] = $companyId;
            $data['uuid'] = (string) Str::uuid();
            if (! isset($data['medical_record_number'])) {
                $last = Patient::withTrashed()->where('company_id', $companyId)->max('id') ?? 0;
                $data['medical_record_number'] = 'MRN-'.str_pad((string) ($last + 1), 6, '0', STR_PAD_LEFT);
            }

            return Patient::query()->create($data);
        });
    }
}
