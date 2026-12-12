<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Pharmacy;

use App\Exceptions\Import\MedicationImportException;
use App\Exceptions\Import\MedicationImportTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pharmacy\StoreMedicationImportRequest;
use App\Http\Requests\Pharmacy\UpdateMedicationImportMappingRequest;
use App\Http\Resources\Pharmacy\MedicationImportJobResource;
use App\Http\Responses\ApiResponse;
use App\Jobs\MedicationImport\PrepareMedicationImportJob;
use App\Models\MedicationImportError;
use App\Models\MedicationImportJob;
use App\Services\MedicationImport\MedicationImportService;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MedicationImportController extends Controller
{
    public function __construct(
        private readonly MedicationImportService $importService,
        private readonly TenantService $tenantService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', MedicationImportJob::class);

        $companyId = $this->tenantService->activeCompanyId();
        $perPage = (int) $request->input('per_page', 15);

        $jobs = MedicationImportJob::query()
            ->where('company_id', $companyId)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('search'), fn ($q) => $q->where('original_filename', 'like', '%'.$request->string('search').'%'))
            ->latest()
            ->paginate(min($perPage, 100));

        return ApiResponse::success(
            MedicationImportJobResource::collection($jobs),
            ['pagination' => [
                'total' => $jobs->total(),
                'per_page' => $jobs->perPage(),
                'current_page' => $jobs->currentPage(),
                'last_page' => $jobs->lastPage(),
            ]],
            Response::HTTP_OK,
        );
    }

    public function store(StoreMedicationImportRequest $request): JsonResponse
    {
        $this->authorize('create', MedicationImportJob::class);

        try {
            $job = $this->importService->createJob(
                $request->file('file'),
                $request->user(),
                (int) $this->tenantService->activeCompanyId(),
            );
        } catch (MedicationImportException $exception) {
            return ApiResponse::error(
                $exception->getErrorCode(),
                $exception->getMessage(),
                $exception->getStatusCode(),
            );
        }

        return ApiResponse::success(
            new MedicationImportJobResource($job->load('requester')),
            ['message' => 'File uploaded. Validation started.'],
            Response::HTTP_ACCEPTED,
        );
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $job = $this->findJob($uuid);
        $this->authorize('view', $job);

        return ApiResponse::success(new MedicationImportJobResource($job->load('requester')), null, Response::HTTP_OK);
    }

    public function updateMapping(UpdateMedicationImportMappingRequest $request, string $uuid): JsonResponse
    {
        $job = $this->findJob($uuid);
        $this->authorize('updateMapping', $job);

        try {
            $this->importService->saveMapping($job, $request->input('mapping'), $request->validated());
        } catch (MedicationImportTransitionException|MedicationImportException $exception) {
            return ApiResponse::error($exception->getErrorCode(), $exception->getMessage(), $exception->getStatusCode());
        }

        return ApiResponse::success(new MedicationImportJobResource($job->fresh()->load('requester')), null, Response::HTTP_OK);
    }

    public function dryRun(Request $request, string $uuid): JsonResponse
    {
        $job = $this->findJob($uuid);
        $this->authorize('dryRun', $job);

        try {
            PrepareMedicationImportJob::dispatch($job->id);
        } catch (\Throwable $exception) {
            return ApiResponse::error('MEDICATION_IMPORT_INVALID', 'Unable to start the dry-run.', Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return ApiResponse::success(
            ['uuid' => $job->uuid, 'status' => 'validating'],
            ['message' => 'Dry-run started. Poll the job for the summary.'],
            Response::HTTP_ACCEPTED,
        );
    }

    public function confirm(Request $request, string $uuid): JsonResponse
    {
        $job = $this->findJob($uuid);
        $this->authorize('execute', $job);

        try {
            $this->importService->confirm($job);
        } catch (MedicationImportTransitionException $exception) {
            return ApiResponse::error($exception->getErrorCode(), $exception->getMessage(), $exception->getStatusCode());
        }

        return ApiResponse::success(
            ['uuid' => $job->uuid, 'status' => 'queued'],
            ['message' => 'Import confirmed and queued.'],
            Response::HTTP_ACCEPTED,
        );
    }

    public function pause(Request $request, string $uuid): JsonResponse
    {
        $job = $this->findJob($uuid);
        $this->authorize('pause', $job);

        try {
            $this->importService->pause($job);
        } catch (MedicationImportTransitionException $exception) {
            return ApiResponse::error($exception->getErrorCode(), $exception->getMessage(), $exception->getStatusCode());
        }

        return ApiResponse::success(['uuid' => $job->uuid, 'status' => 'paused'], null, Response::HTTP_OK);
    }

    public function resume(Request $request, string $uuid): JsonResponse
    {
        $job = $this->findJob($uuid);
        $this->authorize('resume', $job);

        try {
            $this->importService->resume($job);
        } catch (MedicationImportTransitionException $exception) {
            return ApiResponse::error($exception->getErrorCode(), $exception->getMessage(), $exception->getStatusCode());
        }

        return ApiResponse::success(
            ['uuid' => $job->uuid, 'status' => 'queued'],
            ['message' => 'Import resumed.'],
            Response::HTTP_ACCEPTED,
        );
    }

    public function cancel(Request $request, string $uuid): JsonResponse
    {
        $job = $this->findJob($uuid);
        $this->authorize('cancel', $job);

        try {
            $this->importService->cancel($job);
        } catch (MedicationImportTransitionException $exception) {
            return ApiResponse::error($exception->getErrorCode(), $exception->getMessage(), $exception->getStatusCode());
        }

        return ApiResponse::success(['uuid' => $job->uuid, 'status' => 'cancelled'], null, Response::HTTP_OK);
    }

    public function progress(Request $request, string $uuid): JsonResponse
    {
        $job = $this->findJob($uuid);
        $this->authorize('view', $job);

        return ApiResponse::success($this->importService->progress($job), null, Response::HTTP_OK);
    }

    public function errors(Request $request, string $uuid): JsonResponse
    {
        $job = $this->findJob($uuid);
        $this->authorize('view', $job);

        $perPage = (int) $request->input('per_page', 50);

        $errors = MedicationImportError::query()
            ->where('import_job_id', $job->id)
            ->orderBy('row_number')
            ->paginate(min($perPage, 500));

        return ApiResponse::success(
            $errors->items(),
            ['pagination' => [
                'total' => $errors->total(),
                'per_page' => $errors->perPage(),
                'current_page' => $errors->currentPage(),
                'last_page' => $errors->lastPage(),
            ]],
            Response::HTTP_OK,
        );
    }

    public function downloadErrors(Request $request, string $uuid): Response
    {
        $job = $this->findJob($uuid);
        $this->authorize('downloadErrors', $job);

        return $this->importService->errorReport($job);
    }

    private function findJob(string $uuid): MedicationImportJob
    {
        return MedicationImportJob::query()
            ->where('uuid', $uuid)
            ->where('company_id', $this->tenantService->activeCompanyId())
            ->firstOrFail();
    }
}
