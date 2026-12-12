<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Procurement;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;

class ProcurementDashboardController extends Controller
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function show(): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();

        return ApiResponse::success([
            'active_suppliers' => Supplier::query()->where('company_id', $companyId)->where('status', 'active')->count(),
            'open_requisitions' => PurchaseRequisition::query()->where('company_id', $companyId)->whereNotIn('status', ['converted', 'rejected', 'cancelled'])->count(),
            'open_purchase_orders' => PurchaseOrder::query()->where('company_id', $companyId)->whereNotIn('status', ['received', 'closed', 'cancelled'])->count(),
            'unpaid_supplier_invoices' => SupplierInvoice::query()->where('company_id', $companyId)->whereRaw('CAST(balance_due AS DECIMAL(18,2)) > 0')->count(),
        ]);
    }
}
