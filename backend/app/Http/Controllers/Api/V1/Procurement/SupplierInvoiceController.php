<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Procurement;

use App\Actions\Procurement\ApproveSupplierInvoiceAction;
use App\Actions\Procurement\CreateSupplierInvoiceAction;
use App\Actions\Procurement\MatchSupplierInvoiceAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\StoreSupplierInvoiceRequest;
use App\Http\Resources\Procurement\SupplierInvoiceResource;
use App\Http\Responses\ApiResponse;
use App\Models\Company;
use App\Models\PurchaseOrder;
use App\Models\SupplierInvoice;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupplierInvoiceController extends Controller
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function index(Request $request): JsonResponse
    {
        $invoices = SupplierInvoice::query()->where('company_id', $this->tenantService->activeCompanyId())
            ->with('lines.inventoryItem')->latest()->paginate(min((int) $request->input('per_page', 15), 100));

        return ApiResponse::success(SupplierInvoiceResource::collection($invoices), ['pagination' => ['total' => $invoices->total()]]);
    }

    public function store(StoreSupplierInvoiceRequest $request, CreateSupplierInvoiceAction $action): JsonResponse
    {
        $company = Company::query()->findOrFail($this->tenantService->activeCompanyId());
        $data = $request->validated();
        $order = PurchaseOrder::query()->where('company_id', $company->id)->where('uuid', $data['purchase_order_uuid'])->firstOrFail();
        $data['purchase_order_id'] = $order->id;
        unset($data['purchase_order_uuid']);
        foreach ($data['lines'] as $index => $line) {
            $poLine = $order->lines()->where('uuid', $line['po_line_uuid'])->firstOrFail();
            $data['lines'][$index]['purchase_order_line_id'] = $poLine->id;
            $data['lines'][$index]['inventory_item_id'] = $poLine->inventory_item_id;
            $data['lines'][$index]['unit'] = $poLine->unit;
            unset($data['lines'][$index]['po_line_uuid']);
        }
        $invoice = $action->execute($order->supplier, $company, $data, $request->user());

        return ApiResponse::success(new SupplierInvoiceResource($invoice), null, 201);
    }

    public function show(string $uuid): JsonResponse
    {
        return ApiResponse::success(new SupplierInvoiceResource($this->find($uuid)->load('lines.inventoryItem')));
    }

    public function match(Request $request, string $uuid, MatchSupplierInvoiceAction $action): JsonResponse
    {
        return ApiResponse::success(new SupplierInvoiceResource($action->execute($this->find($uuid), $request->user())));
    }

    public function approve(Request $request, string $uuid, ApproveSupplierInvoiceAction $action): JsonResponse
    {
        return ApiResponse::success(new SupplierInvoiceResource($action->execute($this->find($uuid), $request->user())));
    }

    private function find(string $uuid): SupplierInvoice
    {
        return SupplierInvoice::query()->where('company_id', $this->tenantService->activeCompanyId())->where('uuid', $uuid)->firstOrFail();
    }
}
