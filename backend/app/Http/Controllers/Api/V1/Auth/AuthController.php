<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\RegisterPatientAccountAction;
use App\Actions\Tenant\SetActiveContextAction;
use App\Exceptions\Tenant\TenantContextRequiredException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterPatientRequest;
use App\Http\Requests\Auth\SetContextRequest;
use App\Http\Resources\Auth\AuthResource;
use App\Http\Responses\ApiResponse;
use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use App\Services\RBAC\PermissionService;
use App\Services\Tenant\TenantAccessService;
use App\Services\Tenant\TenantContext;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AuthController extends Controller
{
    public function __construct(
        private readonly TenantAccessService $tenantAccess,
        private readonly TenantContext $tenantContext,
        private readonly PermissionService $permissionService,
        private readonly SetActiveContextAction $setActiveContext,
        private readonly RegisterPatientAccountAction $registerPatientAccount,
    ) {}

    public function register(RegisterPatientRequest $request): JsonResponse
    {
        $registered = $this->registerPatientAccount->execute($request->validated());
        $user = $registered['user'];
        $company = $registered['company'];
        $branch = $registered['branch'];

        Auth::guard('web')->login($user);
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        $this->setActiveContext->execute($user, $company, $branch);

        return ApiResponse::success(
            new AuthResource($user, [$company], $company, [$branch], $branch, []),
            null,
            Response::HTTP_CREATED,
        );
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $email = $request->email;
        $emailHash = hash('sha256', strtolower(trim($email)));
        $key = 'login|'.$emailHash.'|'.$request->ip();

        $canLogin = RateLimiter::attempt(
            $key,
            $maxAttempts = 5,
            function () {},
            $decaySeconds = 60,
        );

        if (! $canLogin) {
            throw new HttpException(429, 'Too Many Attempts.');
        }

        $user = User::query()->where('email', $email)->first();

        if ($user === null || ! Hash::check($request->password, $user->password)) {
            throw new AuthenticationException('Invalid credentials.');
        }

        if ($user->status === null || $user->status->value !== 'active') {
            throw new AuthenticationException('Invalid credentials.');
        }

        $remember = $request->boolean('remember', false);

        Auth::guard('web')->login($user, $remember);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        $user->last_login_at = now();
        $user->last_login_ip = (string) $request->ip();
        $user->save();

        RateLimiter::clear($key);

        $companies = $this->tenantAccess->getAccessibleCompanies($user);

        $activeCompany = null;
        $branches = [];
        $activeBranch = null;
        $permissions = [];

        $savedCompanyUuid = $this->tenantContext->getCompanyUuid();
        if ($savedCompanyUuid !== null) {
            $candidate = Company::query()->where('uuid', $savedCompanyUuid)->first();
            if ($candidate !== null && $this->tenantAccess->hasActiveMembership($user, $candidate)) {
                $activeCompany = $candidate;
                $savedBranchUuid = $this->tenantContext->getBranchUuid();
                if ($savedBranchUuid !== null) {
                    $savedBranch = Branch::query()->where('uuid', $savedBranchUuid)->first();
                    if ($savedBranch !== null && $savedBranch->company_id === $activeCompany->id && $this->tenantAccess->canAccessBranch($user, $savedBranch)) {
                        $activeBranch = $savedBranch;
                        $branches = $this->tenantAccess->getAccessibleBranches($user, $activeCompany)->all();
                        $permissions = $this->permissionService->getEffectivePermissions($user)->toArray();
                    }
                }
            } else {
                $this->tenantContext->clear();
            }
        }

        return ApiResponse::success(
            new AuthResource($user, $companies->all(), $activeCompany, $branches, $activeBranch, $permissions),
            null,
            Response::HTTP_OK,
        );
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        $this->tenantContext->clear();

        if ($request->hasSession() && session()->isStarted()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        Auth::guard('web')->logout();

        return ApiResponse::success(null, null, Response::HTTP_OK);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            throw new AuthenticationException('Unauthenticated.');
        }

        $companies = $this->tenantAccess->getAccessibleCompanies($user)->all();
        $activeCompany = null;
        $branches = [];
        $activeBranch = null;
        $permissions = [];

        $companyUuid = $this->tenantContext->getCompanyUuid();
        if ($companyUuid !== null) {
            $activeCompany = Company::query()->where('uuid', $companyUuid)->first();
            if ($activeCompany !== null) {
                $branches = $this->tenantAccess->getAccessibleBranches($user, $activeCompany)->all();
                $branchUuid = $this->tenantContext->getBranchUuid();
                if ($branchUuid !== null) {
                    $activeBranch = Branch::query()->where('uuid', $branchUuid)->first();
                }
                $permissions = $this->permissionService->getEffectivePermissions($user)->toArray();
            }
        }

        return ApiResponse::success(
            new AuthResource($user, $companies, $activeCompany, $branches, $activeBranch, $permissions),
            null,
            Response::HTTP_OK,
        );
    }

    public function context(SetContextRequest $request): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            throw new AuthenticationException('Unauthenticated.');
        }

        $company = Company::query()->where('uuid', $request->company_uuid)->firstOrFail();
        $branch = null;

        if ($request->filled('branch_uuid')) {
            $branch = Branch::query()->where('uuid', $request->branch_uuid)->firstOrFail();
        }

        $this->setActiveContext->execute($user, $company, $branch);

        return ApiResponse::success([
            'active_company_uuid' => $company->uuid,
            'active_branch_uuid' => $branch?->uuid,
        ], null, Response::HTTP_OK);
    }

    public function permissions(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            throw new AuthenticationException('Unauthenticated.');
        }

        if (! $this->tenantContext->hasContext()) {
            throw new TenantContextRequiredException('Tenant context is required. Use PUT /api/v1/auth/context to set active company.');
        }

        $permissions = $this->permissionService->getEffectivePermissions($user);

        return ApiResponse::success([
            'permissions' => $permissions->toArray(),
        ], null, Response::HTTP_OK);
    }
}
