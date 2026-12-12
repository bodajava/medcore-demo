<?php

declare(strict_types=1);

namespace App\Actions\Tenant;

use App\Enums\BranchStatus;
use App\Enums\CompanyStatus;
use App\Enums\MembershipStatus;
use App\Exceptions\Tenant\BranchAccessDeniedException;
use App\Exceptions\Tenant\BranchNotInCompanyException;
use App\Exceptions\Tenant\TenantAccessDeniedException;
use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use App\Services\Tenant\TenantContext;

class SetActiveContextAction
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function execute(User $user, Company $company, ?Branch $branch = null): void
    {
        $membership = $user->memberships()
            ->where('company_id', $company->id)
            ->first();

        if ($membership === null) {
            throw new TenantAccessDeniedException;
        }

        if ($membership->status !== MembershipStatus::Active) {
            throw new TenantAccessDeniedException;
        }

        if ($company->status !== CompanyStatus::Active) {
            throw new TenantAccessDeniedException;
        }

        if ($branch !== null) {
            if ($branch->company_id !== $company->id) {
                throw new BranchNotInCompanyException;
            }

            if ($branch->status !== BranchStatus::Active) {
                throw new BranchAccessDeniedException('Access denied to this branch.');
            }

            $canAccess = $membership->is_owner || $branch->branchAccess()
                ->where('user_id', $user->id)
                ->exists();

            if (! $canAccess) {
                throw new BranchAccessDeniedException;
            }
        }

        $this->tenantContext->setContext($company, $branch);
    }
}
