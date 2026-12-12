<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Actions\Accounting\CloseAccountingPeriodAction;
use App\Actions\Accounting\LockAccountingPeriodAction;
use App\Enums\AccountingPeriodStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Accounting\StoreAccountingPeriodRequest;
use App\Http\Resources\Accounting\AccountingPeriodResource;
use App\Http\Responses\ApiResponse;
use App\Models\AccountingPeriod;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AccountingPeriodController extends Controller
{
    public function __construct(
        private readonly CloseAccountingPeriodAction $closePeriod,
        private readonly LockAccountingPeriodAction $lockPeriod,
        private readonly TenantService $tenantService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', AccountingPeriod::class);

        $companyId = $this->tenantService->activeCompanyId();
        $perPage = (int) $request->input('per_page', 15);

        $periods = AccountingPeriod::query()
            ->where('company_id', $companyId)
            ->orderBy('starts_at', 'desc')
            ->paginate(min($perPage, 100));

        return ApiResponse::success(
            AccountingPeriodResource::collection($periods),
            ['pagination' => [
                'total' => $periods->total(),
                'per_page' => $periods->perPage(),
                'current_page' => $periods->currentPage(),
                'last_page' => $periods->lastPage(),
            ]],
            Response::HTTP_OK,
        );
    }

    public function store(StoreAccountingPeriodRequest $request): JsonResponse
    {
        $this->authorize('create', AccountingPeriod::class);

        $data = $request->validated();
        $period = AccountingPeriod::query()->create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $this->tenantService->activeCompanyId(),
            'name' => $data['name'],
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'],
            'status' => AccountingPeriodStatus::Open,
        ]);

        return ApiResponse::success(new AccountingPeriodResource($period), null, Response::HTTP_CREATED);
    }

    public function close(Request $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $period = AccountingPeriod::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('close', $period);

        $period = $this->closePeriod->execute($period, $request->user());

        return ApiResponse::success(new AccountingPeriodResource($period), null, Response::HTTP_OK);
    }

    public function lock(Request $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $period = AccountingPeriod::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('lock', $period);

        $period = $this->lockPeriod->execute($period, $request->user());

        return ApiResponse::success(new AccountingPeriodResource($period), null, Response::HTTP_OK);
    }
}
