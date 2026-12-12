<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\DoctorStatus;
use App\Enums\MembershipStatus;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\StoreStaffAccountRequest;
use App\Http\Requests\Auth\UpdateStaffAccountRequest;
use App\Http\Responses\ApiResponse;
use App\Models\BranchAccess;
use App\Models\CompanyMembership;
use App\Models\CompanyUserRole;
use App\Models\Doctor;
use App\Models\Role;
use App\Models\User;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class UserManagementController extends Controller
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function index(): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $memberships = CompanyMembership::query()
            ->where('company_id', $companyId)
            ->with(['user', 'roles.role'])
            ->latest('id')
            ->get();

        return ApiResponse::success($memberships->map(fn (CompanyMembership $membership): array => [
            'uuid' => $membership->user->uuid,
            'name' => $membership->user->name,
            'name_ar' => $membership->user->name_ar,
            'email' => $membership->user->email,
            'phone' => $membership->user->phone,
            'status' => $membership->user->status->value,
            'role' => $membership->roles->first()?->role?->slug ?? 'staff',
            'last_login_at' => $membership->user->last_login_at?->toIso8601String(),
            'created_at' => $membership->user->created_at?->toIso8601String(),
        ])->values());
    }

    public function store(StoreStaffAccountRequest $request): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $branchId = $this->tenantService->activeBranchId();
        $data = $request->validated();

        if ($branchId === null) {
            return ApiResponse::error('BRANCH_CONTEXT_REQUIRED', 'An active branch is required.', Response::HTTP_CONFLICT);
        }

        $user = DB::transaction(function () use ($data, $companyId, $branchId): User {
            $user = User::query()->create([
                'uuid' => (string) Str::uuid(), 'name' => $data['name'], 'name_ar' => $data['name_ar'] ?? null,
                'email' => $data['email'], 'phone' => $data['phone'] ?? null, 'password' => $data['password'],
                'status' => UserStatus::Active, 'locale' => 'en', 'timezone' => config('app.timezone'),
            ]);
            $membership = CompanyMembership::query()->create([
                'company_id' => $companyId, 'user_id' => $user->id, 'status' => MembershipStatus::Active,
                'is_owner' => false, 'joined_at' => now(),
            ]);
            BranchAccess::query()->create(['branch_id' => $branchId, 'user_id' => $user->id, 'is_default' => true]);
            $role = Role::query()->firstOrCreate(
                ['company_id' => $companyId, 'slug' => $data['role']],
                ['uuid' => (string) Str::uuid(), 'name' => ucfirst($data['role']), 'is_system' => true],
            );
            CompanyUserRole::query()->create(['company_user_id' => $membership->id, 'role_id' => $role->id]);

            if ($data['role'] === 'doctor') {
                Doctor::query()->create([
                    'uuid' => (string) Str::uuid(), 'company_id' => $companyId, 'user_id' => $user->id,
                    'employee_number' => 'DOC-'.str_pad((string) $user->id, 6, '0', STR_PAD_LEFT),
                    'name' => $user->name, 'name_ar' => $user->name_ar, 'email' => $user->email,
                    'phone' => $user->phone, 'specialty' => $data['specialty'],
                    'license_number' => $data['license_number'], 'status' => DoctorStatus::Available,
                ])->branches()->attach($branchId, ['is_primary' => true]);
            }

            return $user;
        });

        return ApiResponse::success(['uuid' => $user->uuid, 'name' => $user->name, 'email' => $user->email, 'role' => $data['role'], 'status' => $user->status->value], null, Response::HTTP_CREATED);
    }

    public function update(UpdateStaffAccountRequest $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $membership = $this->membership($companyId, $uuid);
        $data = $request->validated();

        DB::transaction(function () use ($membership, $data, $companyId): void {
            $userData = array_filter([
                'name' => $data['name'] ?? null, 'name_ar' => $data['name_ar'] ?? null,
                'email' => $data['email'] ?? null, 'phone' => $data['phone'] ?? null,
                'password' => $data['password'] ?? null,
            ], fn (mixed $value): bool => $value !== null);
            $membership->user->update($userData);

            if (isset($data['role'])) {
                $role = Role::query()->firstOrCreate(
                    ['company_id' => $companyId, 'slug' => $data['role']],
                    ['uuid' => (string) Str::uuid(), 'name' => ucfirst($data['role']), 'is_system' => true],
                );
                CompanyUserRole::query()->where('company_user_id', $membership->id)->delete();
                CompanyUserRole::query()->create(['company_user_id' => $membership->id, 'role_id' => $role->id]);
            }

            $doctor = $membership->user->doctor;
            if (($data['role'] ?? null) === 'doctor' || $doctor instanceof Doctor) {
                $doctor = Doctor::query()->firstOrNew(['user_id' => $membership->user_id]);
                if (! $doctor->exists) {
                    $doctor->uuid = (string) Str::uuid();
                    $doctor->employee_number = 'DOC-'.str_pad((string) $membership->user_id, 6, '0', STR_PAD_LEFT);
                }
                $doctor->fill(
                    ['company_id' => $companyId, 'name' => $membership->user->name, 'name_ar' => $membership->user->name_ar,
                        'email' => $membership->user->email, 'phone' => $membership->user->phone,
                        'specialty' => $data['specialty'] ?? $doctor?->specialty ?? 'General Medicine',
                        'license_number' => $data['license_number'] ?? $doctor?->license_number ?? 'PENDING',
                        'status' => DoctorStatus::Available],
                );
                $doctor->save();
                $branchId = $this->tenantService->activeBranchId();
                if ($branchId !== null) {
                    $doctor->branches()->syncWithoutDetaching([$branchId => ['is_primary' => true]]);
                }
            }
        });

        return ApiResponse::success(['uuid' => $membership->user->uuid, 'name' => $membership->user->fresh()->name]);
    }

    public function destroy(Request $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $membership = $this->membership($companyId, $uuid);
        if ($membership->user_id === $request->user()->id) {
            return ApiResponse::error('SELF_DELETE_FORBIDDEN', 'You cannot delete your own account.', Response::HTTP_CONFLICT);
        }

        DB::transaction(function () use ($membership): void {
            $membership->user->doctor?->delete();
            CompanyUserRole::query()->where('company_user_id', $membership->id)->delete();
            BranchAccess::query()->where('user_id', $membership->user_id)->delete();
            $membership->delete();
            $membership->user->delete();
        });

        return ApiResponse::success(null);
    }

    private function membership(int $companyId, string $uuid): CompanyMembership
    {
        return CompanyMembership::query()
            ->where('company_id', $companyId)
            ->whereHas('user', fn ($query) => $query->where('uuid', $uuid))
            ->with(['user.doctor', 'roles.role'])
            ->firstOrFail();
    }
}
