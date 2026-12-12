<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Actions\Accounting\CreateJournalEntryAction;
use App\Actions\Accounting\PostJournalEntryAction;
use App\Actions\Accounting\ReverseJournalEntryAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Accounting\StoreJournalEntryRequest;
use App\Http\Resources\Accounting\JournalEntryResource;
use App\Http\Responses\ApiResponse;
use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\Patient;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class JournalEntryController extends Controller
{
    public function __construct(
        private readonly CreateJournalEntryAction $storeEntry,
        private readonly PostJournalEntryAction $postEntry,
        private readonly ReverseJournalEntryAction $reverseEntry,
        private readonly TenantService $tenantService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', JournalEntry::class);

        $companyId = $this->tenantService->activeCompanyId();
        $perPage = (int) $request->input('per_page', 15);

        $entries = JournalEntry::query()
            ->with('lines.account')
            ->where('company_id', $companyId)
            ->when($request->has('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderBy('entry_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(min($perPage, 100));

        return ApiResponse::success(
            JournalEntryResource::collection($entries),
            ['pagination' => [
                'total' => $entries->total(),
                'per_page' => $entries->perPage(),
                'current_page' => $entries->currentPage(),
                'last_page' => $entries->lastPage(),
            ]],
            Response::HTTP_OK,
        );
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $entry = JournalEntry::query()
            ->with(['lines.account', 'lines.patient'])
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('view', $entry);

        return ApiResponse::success(new JournalEntryResource($entry), null, Response::HTTP_OK);
    }

    public function store(StoreJournalEntryRequest $request): JsonResponse
    {
        $this->authorize('create', JournalEntry::class);

        $companyId = $this->tenantService->activeCompanyId();
        $data = $request->validated();
        $data['company_id'] = $companyId;

        foreach ($data['lines'] as $key => $line) {
            $data['lines'][$key]['account_id'] = Account::query()
                ->where('uuid', $line['account_uuid'])
                ->where('company_id', $companyId)
                ->valueOrFail('id');
            $data['lines'][$key]['patient_id'] = isset($line['patient_uuid'])
                ? Patient::query()->where('uuid', $line['patient_uuid'])->where('company_id', $companyId)->value('id')
                : null;
            unset($data['lines'][$key]['account_uuid'], $data['lines'][$key]['patient_uuid']);
        }

        $entry = $this->storeEntry->execute($data, $request->user());
        $entry->load(['lines.account']);

        return ApiResponse::success(new JournalEntryResource($entry), null, Response::HTTP_CREATED);
    }

    public function post(Request $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $entry = JournalEntry::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('post', $entry);

        $entry = $this->postEntry->execute($entry, $request->user());
        $entry->load(['lines.account']);

        return ApiResponse::success(new JournalEntryResource($entry), null, Response::HTTP_OK);
    }

    public function reverse(Request $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $entry = JournalEntry::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('reverse', $entry);

        $reversal = $this->reverseEntry->execute($entry, $request->user());
        $reversal->load(['lines.account']);

        return ApiResponse::success(new JournalEntryResource($reversal), null, Response::HTTP_OK);
    }
}
