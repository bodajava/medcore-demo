<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Billing;

use App\Http\Controllers\Controller;
use App\Http\Resources\Billing\PaymentResource;
use App\Http\Responses\ApiResponse;
use App\Models\Payment;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PaymentController extends Controller
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Payment::class);

        $companyId = $this->tenantService->activeCompanyId();
        $perPage = (int) $request->input('per_page', 15);

        $payments = Payment::query()
            ->with('invoice')
            ->where('company_id', $companyId)
            ->when($request->filled('invoice_uuid'), fn ($q) => $q->whereHas('invoice', fn ($i) => $i->where('uuid', $request->string('invoice_uuid'))))
            ->when($request->has('method'), fn ($q) => $q->where('method', $request->string('method')))
            ->orderBy('paid_at', 'desc')
            ->paginate(min($perPage, 100));

        return ApiResponse::success(
            PaymentResource::collection($payments),
            ['pagination' => [
                'total' => $payments->total(),
                'per_page' => $payments->perPage(),
                'current_page' => $payments->currentPage(),
                'last_page' => $payments->lastPage(),
            ]],
            Response::HTTP_OK,
        );
    }
}
