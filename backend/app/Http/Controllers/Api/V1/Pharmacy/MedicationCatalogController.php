<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Pharmacy;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pharmacy\ActivateCompanyMedicationRequest;
use App\Http\Resources\Pharmacy\MedicationCatalogItemResource;
use App\Http\Responses\ApiResponse;
use App\Models\Company;
use App\Models\Medication;
use App\Models\MedicationCatalogItem;
use App\Models\MedicationCatalogSectorAssignment;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class MedicationCatalogController extends Controller
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', MedicationCatalogItem::class);

        $perPage = (int) $request->input('per_page', 15);

        $items = MedicationCatalogItem::query()
            ->with('sectorAssignments')
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($w) => $w
                ->where('generic_name', 'like', '%'.$request->string('search').'%')
                ->orWhere('brand_name', 'like', '%'.$request->string('search').'%')
                ->orWhere('name_ar', 'like', '%'.$request->string('search').'%')
                ->orWhere('gtin', 'like', '%'.$request->string('search').'%')
                ->orWhere('barcode', 'like', '%'.$request->string('search').'%')))
            ->when($request->filled('sector'), fn ($q) => $q->whereHas('sectorAssignments', fn ($w) => $w->where('sector_type', $request->string('sector'))))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('controlled_substance'), fn ($q) => $q->where('controlled_substance', $request->boolean('controlled_substance')))
            ->orderBy('generic_name')
            ->paginate(min($perPage, 100));

        return ApiResponse::success(
            MedicationCatalogItemResource::collection($items),
            ['pagination' => [
                'total' => $items->total(),
                'per_page' => $items->perPage(),
                'current_page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
            ]],
            Response::HTTP_OK,
        );
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $item = MedicationCatalogItem::with('sectorAssignments')->findOrFail($id);
        $this->authorize('view', $item);

        return ApiResponse::success(new MedicationCatalogItemResource($item), null, Response::HTTP_OK);
    }

    public function sectors(Request $request): JsonResponse
    {
        $this->authorize('viewAny', MedicationCatalogItem::class);

        $stats = DB::table('medication_catalog_sector_assignments')
            ->selectRaw('sector_type, COUNT(*) AS total')
            ->groupBy('sector_type')
            ->pluck('total', 'sector_type');

        return ApiResponse::success([
            'pharmacy' => (int) ($stats['pharmacy'] ?? 0),
            'clinic' => (int) ($stats['clinic'] ?? 0),
            'hospital' => (int) ($stats['hospital'] ?? 0),
            'total' => MedicationCatalogItem::count(),
        ], null, Response::HTTP_OK);
    }

    public function updateSectors(Request $request, int $id): JsonResponse
    {
        $item = MedicationCatalogItem::findOrFail($id);
        $this->authorize('manageSectors', $item);

        $validated = $request->validate([
            'sectors' => ['required', 'array'],
            'sectors.*' => ['required', Rule::in(['pharmacy', 'clinic', 'hospital'])],
        ]);

        $sectors = array_values(array_unique($validated['sectors']));

        DB::transaction(function () use ($item, $sectors): void {
            MedicationCatalogSectorAssignment::where('catalog_item_id', $item->id)->delete();

            foreach ($sectors as $sector) {
                MedicationCatalogSectorAssignment::create([
                    'catalog_item_id' => $item->id,
                    'sector_type' => $sector,
                ]);
            }
        });

        return ApiResponse::success(
            new MedicationCatalogItemResource($item->load('sectorAssignments')),
            null,
            Response::HTTP_OK,
        );
    }

    /**
     * Activate catalog items as the company's own medications (bounded
     * payload, upsert by company_id + catalog_item_id).
     */
    public function activate(ActivateCompanyMedicationRequest $request): JsonResponse
    {
        $this->authorize('activateCompanyMedication', MedicationCatalogItem::class);

        $companyId = (int) $this->tenantService->activeCompanyId();
        $company = Company::findOrFail($companyId);

        $catalogIds = array_unique(array_map('intval', $request->input('catalog_ids')));
        $status = $request->input('status', 'active');
        $reorderLevel = $request->input('reorder_level');
        $sectors = $request->input('sectors', []);

        $items = MedicationCatalogItem::whereIn('id', $catalogIds)->get();
        if ($items->count() !== count($catalogIds)) {
            return ApiResponse::error(
                'MEDICATION_CATALOG_INVALID',
                'One or more catalog items do not exist.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        $payload = [];
        foreach ($items as $item) {
            $payload[] = [
                'company_id' => $companyId,
                'catalog_item_id' => $item->id,
                'uuid' => (string) Str::uuid(),
                'sku' => $item->sku ?? $item->source_code ?? ('CAT-'.$item->id),
                'generic_name' => $item->generic_name,
                'brand_name' => $item->brand_name,
                'name_ar' => $item->name_ar,
                'dosage_form' => $item->dosage_form,
                'strength' => $item->strength_value !== null
                    ? trim((string) (float) $item->strength_value.($item->strength_unit ? ' '.$item->strength_unit : ''))
                    : null,
                'unit' => $item->package_unit,
                'barcode' => $item->barcode,
                'requires_prescription' => $item->requires_prescription,
                'controlled_substance' => $item->controlled_substance,
                'reorder_level' => $reorderLevel ?? 0,
                'status' => $status,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        $inserted = 0;
        $updated = 0;

        DB::transaction(function () use ($payload, $companyId, $sectors, &$inserted, &$updated): void {
            $catalogIds = array_column($payload, 'catalog_item_id');

            $existing = Medication::where('company_id', $companyId)
                ->whereIn('catalog_item_id', $catalogIds)
                ->pluck('catalog_item_id')
                ->flip();

            Medication::upsert($payload, ['company_id', 'catalog_item_id'], [
                'sku', 'generic_name', 'brand_name', 'name_ar', 'dosage_form',
                'strength', 'unit', 'barcode', 'requires_prescription',
                'controlled_substance', 'reorder_level', 'status',
            ]);

            $inserted = count($payload) - count($existing);
            $updated = count($existing);

            if ($sectors !== []) {
                $itemIds = MedicationCatalogItem::whereIn('id', $catalogIds)->pluck('id');
                $assignments = [];
                foreach ($itemIds as $itemId) {
                    foreach (array_values(array_unique($sectors)) as $sector) {
                        $assignments[] = [
                            'catalog_item_id' => $itemId,
                            'sector_type' => $sector,
                        ];
                    }
                }

                if ($assignments !== []) {
                    MedicationCatalogSectorAssignment::upsert(
                        $assignments,
                        ['catalog_item_id', 'sector_type'],
                        ['sector_type'],
                    );
                }
            }
        });

        return ApiResponse::success(
            [
                'activated' => $inserted,
                'updated' => $updated,
                'total' => count($payload),
            ],
            null,
            Response::HTTP_OK,
        );
    }
}
