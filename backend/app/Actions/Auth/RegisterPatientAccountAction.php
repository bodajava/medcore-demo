<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Enums\BranchStatus;
use App\Enums\CompanyStatus;
use App\Enums\MembershipStatus;
use App\Enums\PatientStatus;
use App\Enums\UserStatus;
use App\Models\Branch;
use App\Models\BranchAccess;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\CompanyUserRole;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

class RegisterPatientAccountAction
{
    /** @return array{user: User, company: Company, branch: Branch} */
    public function execute(array $data): array
    {
        $company = Company::query()
            ->where('code', (string) config('auth.public_registration.company_code'))
            ->where('status', CompanyStatus::Active)
            ->first();

        $branch = $company === null ? null : Branch::query()
            ->where('company_id', $company->id)
            ->where('code', (string) config('auth.public_registration.branch_code'))
            ->where('status', BranchStatus::Active)
            ->first();

        if ($company === null || $branch === null) {
            throw new ServiceUnavailableHttpException(null, 'Patient registration is not configured for an active facility.');
        }

        return DB::transaction(function () use ($data, $company, $branch): array {
            $uuid = (string) Str::uuid();
            $user = User::query()->create([
                'uuid' => $uuid,
                'name' => $data['name'],
                'name_ar' => $data['name_ar'] ?? null,
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'],
                'status' => UserStatus::Active,
                'locale' => $data['locale'] ?? 'en',
                'timezone' => config('app.timezone'),
            ]);

            $membership = CompanyMembership::query()->create([
                'company_id' => $company->id,
                'user_id' => $user->id,
                'status' => MembershipStatus::Active,
                'is_owner' => false,
                'joined_at' => now(),
            ]);

            BranchAccess::query()->create([
                'branch_id' => $branch->id,
                'user_id' => $user->id,
                'is_default' => true,
            ]);

            $role = Role::query()->firstOrCreate(
                ['company_id' => $company->id, 'slug' => 'patient'],
                [
                    'uuid' => (string) Str::uuid(),
                    'name' => 'Patient',
                    'name_ar' => 'مريض',
                    'description' => 'Self-service patient portal account',
                    'is_system' => true,
                ],
            );

            CompanyUserRole::query()->create([
                'company_user_id' => $membership->id,
                'role_id' => $role->id,
            ]);

            Patient::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $company->id,
                'branch_id' => $branch->id,
                'user_id' => $user->id,
                'medical_record_number' => 'MRN-'.strtoupper(substr(str_replace('-', '', $uuid), 0, 12)),
                'name' => $data['name'],
                'name_ar' => $data['name_ar'] ?? null,
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'gender' => $data['gender'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'status' => PatientStatus::Active,
            ]);

            return ['user' => $user->fresh(), 'company' => $company, 'branch' => $branch];
        });
    }
}
