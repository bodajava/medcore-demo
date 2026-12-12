<?php

declare(strict_types=1);

namespace App\Services\Tenant;

use App\Models\Branch;
use App\Models\Company;
use Illuminate\Support\Facades\Session;

class TenantContext
{
    private const COMPANY_KEY = 'tenant_active_company_uuid';

    private const BRANCH_KEY = 'tenant_active_branch_uuid';

    public function setCompany(Company $company): void
    {
        Session::put(self::COMPANY_KEY, $company->uuid);
    }

    public function getCompanyUuid(): ?string
    {
        return Session::get(self::COMPANY_KEY);
    }

    public function setBranch(Branch $branch): void
    {
        Session::put(self::BRANCH_KEY, $branch->uuid);
    }

    public function getBranchUuid(): ?string
    {
        return Session::get(self::BRANCH_KEY);
    }

    public function hasContext(): bool
    {
        return Session::has(self::COMPANY_KEY);
    }

    public function clear(): void
    {
        Session::forget([self::COMPANY_KEY, self::BRANCH_KEY]);
    }

    public function setContext(Company $company, ?Branch $branch = null): void
    {
        Session::put(self::COMPANY_KEY, $company->uuid);

        if ($branch !== null) {
            Session::put(self::BRANCH_KEY, $branch->uuid);
        } else {
            Session::forget(self::BRANCH_KEY);
        }
    }
}
