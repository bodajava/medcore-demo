<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Enums\AccountType;
use App\Http\Controllers\Controller;
use App\Http\Resources\Accounting\AccountResource;
use App\Http\Responses\ApiResponse;
use App\Models\Account;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AccountController extends Controller
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Account::class);

        $companyId = $this->tenantService->activeCompanyId();

        $accounts = Account::query()
            ->with('parent')
            ->where('company_id', $companyId)
            ->when($request->has('type'), fn ($q) => $q->where('type', $request->string('type')))
            ->when($request->boolean('active_only'), fn ($q) => $q->where('is_active', true))
            ->orderBy('code')
            ->get();

        return ApiResponse::success(
            AccountResource::collection($accounts),
            ['meta' => ['total' => $accounts->count()]],
            Response::HTTP_OK,
        );
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Account::class);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:255'],
            'name_ar' => ['nullable', 'string', 'max:255'],
            'type' => ['required', 'string', 'in:asset,liability,equity,revenue,expense'],
            'parent_uuid' => ['nullable', 'string', 'uuid'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $companyId = $this->tenantService->activeCompanyId();

        $account = Account::query()->create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $companyId,
            'code' => $data['code'],
            'name' => $data['name'],
            'name_ar' => $data['name_ar'] ?? null,
            'type' => AccountType::from($data['type']),
            'parent_id' => isset($data['parent_uuid'])
                ? Account::query()->where('uuid', $data['parent_uuid'])->where('company_id', $companyId)->value('id')
                : null,
            'is_active' => $data['is_active'] ?? true,
        ]);
        $account->load('parent');

        return ApiResponse::success(new AccountResource($account), null, Response::HTTP_CREATED);
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $account = Account::query()
            ->with('parent')
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('view', $account);

        return ApiResponse::success(new AccountResource($account), null, Response::HTTP_OK);
    }
}
