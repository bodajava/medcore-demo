<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\Dashboard\HomeDashboardService;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HomeDashboardController extends Controller
{
    public function __construct(
        private readonly HomeDashboardService $dashboard,
        private readonly TenantService $tenantService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();

        return ApiResponse::success($this->dashboard->forCompany($companyId), null, 200);
    }
}
