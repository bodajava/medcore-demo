<?php

declare(strict_types=1);

namespace App\Services\Tenant;

use App\Enums\BranchStatus;
use App\Enums\CompanyStatus;
use App\Enums\MembershipStatus;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class TenantAccessService
{
    public function getMembership(User $user, Company $company): ?CompanyMembership
    {
        return CompanyMembership::query()
            ->where('user_id', $user->id)
            ->where('company_id', $company->id)
            ->first();
    }

    public function hasActiveMembership(User $user, Company $company): bool
    {
        $membership = $this->getMembership($user, $company);

        return $membership !== null && $membership->status === MembershipStatus::Active;
    }

    public function getAccessibleCompanies(User $user): Collection
    {
        return Company::query()
            ->where('status', CompanyStatus::Active)
            ->whereIn('id', CompanyMembership::query()
                ->select('company_id')
                ->where('user_id', $user->id)
                ->where('status', MembershipStatus::Active)
            )
            ->get();
    }

    public function getAccessibleBranches(User $user, Company $company): Collection
    {
        if (! $this->hasActiveMembership($user, $company)) {
            return new Collection;
        }

        $membership = $this->getMembership($user, $company);

        return Branch::query()
            ->where('company_id', $company->id)
            ->where('status', BranchStatus::Active)
            ->where(function ($query) use ($user, $membership) {
                if ($membership !== null && $membership->is_owner) {
                    return;
                }
                $query->whereIn('id', function ($q) use ($user) {
                    $q->select('branch_id')
                        ->from('branch_user')
                        ->where('user_id', $user->id);
                });
            })
            ->get();
    }

    public function canAccessBranch(User $user, Branch $branch): bool
    {
        $membership = $this->getMembership($user, $branch->company);
        if ($membership === null || $membership->status !== MembershipStatus::Active) {
            return false;
        }

        if ($membership->is_owner) {
            return true;
        }

        return $branch->branchAccess()
            ->where('user_id', $user->id)
            ->exists();
    }
}
