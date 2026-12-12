<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\EMR;

use App\Actions\EMR\AmendEncounterAction;
use App\Actions\EMR\CancelEncounterAction;
use App\Actions\EMR\CreateEncounterAction;
use App\Actions\EMR\RecordEncounterDiagnosesAction;
use App\Actions\EMR\RecordEncounterProceduresAction;
use App\Actions\EMR\RecordEncounterVitalsAction;
use App\Actions\EMR\SignEncounterAction;
use App\Actions\EMR\UpdateEncounterAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\EMR\AmendEncounterRequest;
use App\Http\Requests\EMR\CancelEncounterRequest;
use App\Http\Requests\EMR\SignEncounterRequest;
use App\Http\Requests\EMR\StoreEncounterDiagnosesRequest;
use App\Http\Requests\EMR\StoreEncounterProceduresRequest;
use App\Http\Requests\EMR\StoreEncounterRequest;
use App\Http\Requests\EMR\StoreEncounterVitalRequest;
use App\Http\Requests\EMR\UpdateEncounterRequest;
use App\Http\Resources\EMR\EncounterDiagnosisResource;
use App\Http\Resources\EMR\EncounterProcedureResource;
use App\Http\Resources\EMR\EncounterResource;
use App\Http\Resources\EMR\EncounterVitalResource;
use App\Http\Responses\ApiResponse;
use App\Models\Admission;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\EncounterDiagnosis;
use App\Models\EncounterProcedure;
use App\Models\EncounterVital;
use App\Models\Patient;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EncounterController extends Controller
{
    public function __construct(
        private readonly CreateEncounterAction $createEncounter,
        private readonly UpdateEncounterAction $updateEncounter,
        private readonly SignEncounterAction $signEncounter,
        private readonly AmendEncounterAction $amendEncounter,
        private readonly CancelEncounterAction $cancelEncounter,
        private readonly RecordEncounterVitalsAction $recordVitals,
        private readonly RecordEncounterDiagnosesAction $recordDiagnoses,
        private readonly RecordEncounterProceduresAction $recordProcedures,
        private readonly TenantService $tenantService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Encounter::class);

        $companyId = $this->tenantService->activeCompanyId();
        $perPage = (int) $request->input('per_page', 15);

        $encounters = Encounter::query()
            ->with(['patient', 'doctor'])
            ->where('company_id', $companyId)
            ->when($request->has('patient_uuid'), fn ($q) => $q->whereIn('patient_id', Patient::query()->where('uuid', $request->string('patient_uuid'))->select('id')))
            ->when($request->has('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->has('type'), fn ($q) => $q->where('type', $request->string('type')))
            ->orderByDesc('started_at')
            ->paginate(min($perPage, 100));

        return ApiResponse::success(
            EncounterResource::collection($encounters),
            ['pagination' => [
                'total' => $encounters->total(),
                'per_page' => $encounters->perPage(),
                'current_page' => $encounters->currentPage(),
                'last_page' => $encounters->lastPage(),
            ]],
            Response::HTTP_OK,
        );
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();

        $encounter = Encounter::query()
            ->with(['patient', 'doctor', 'appointment', 'admission', 'amendedFrom', 'vitals.recordedBy', 'diagnoses.diagnosedBy', 'procedures.performedBy'])
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('view', $encounter);

        return ApiResponse::success(new EncounterResource($encounter), null, Response::HTTP_OK);
    }

    public function store(StoreEncounterRequest $request): JsonResponse
    {
        $this->authorize('create', Encounter::class);

        $companyId = $this->tenantService->activeCompanyId();
        $data = $request->validated();

        $data['patient_id'] = Patient::query()
            ->where('uuid', $data['patient_uuid'])
            ->where('company_id', $companyId)
            ->valueOrFail('id');
        $data['doctor_id'] = isset($data['doctor_uuid'])
            ? Doctor::query()->where('uuid', $data['doctor_uuid'])->where('company_id', $companyId)->valueOrFail('id')
            : null;
        $data['appointment_id'] = isset($data['appointment_uuid'])
            ? Appointment::query()->where('uuid', $data['appointment_uuid'])->where('company_id', $companyId)->valueOrFail('id')
            : null;
        $data['admission_id'] = isset($data['admission_uuid'])
            ? Admission::query()->where('uuid', $data['admission_uuid'])->where('company_id', $companyId)->valueOrFail('id')
            : null;

        unset($data['patient_uuid'], $data['doctor_uuid'], $data['appointment_uuid'], $data['admission_uuid']);

        $encounter = $this->createEncounter->execute($data, $request->user());
        $encounter->load(['patient', 'doctor']);

        return ApiResponse::success(new EncounterResource($encounter), null, Response::HTTP_CREATED);
    }

    public function update(UpdateEncounterRequest $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();

        $encounter = Encounter::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('update', $encounter);

        $encounter = $this->updateEncounter->execute($encounter, $request->validated(), $request->user());

        return ApiResponse::success(new EncounterResource($encounter), null, Response::HTTP_OK);
    }

    public function sign(SignEncounterRequest $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();

        $encounter = Encounter::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('sign', $encounter);

        $encounter = $this->signEncounter->execute($encounter, $request->user());

        return ApiResponse::success(new EncounterResource($encounter), null, Response::HTTP_OK);
    }

    public function amend(AmendEncounterRequest $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();

        $encounter = Encounter::query()
            ->with(['vitals', 'diagnoses', 'procedures'])
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('amend', $encounter);

        $data = $request->validated();
        $doctorId = isset($data['doctor_uuid'])
            ? Doctor::query()->where('uuid', $data['doctor_uuid'])->where('company_id', $companyId)->valueOrFail('id')
            : null;

        unset($data['doctor_uuid'], $data['amendment_reason']);

        if ($doctorId !== null) {
            $data['doctor_id'] = $doctorId;
        }

        $amendment = $this->amendEncounter->execute($encounter, $data, $request->user());

        return ApiResponse::success(new EncounterResource($amendment), null, Response::HTTP_OK);
    }

    public function cancel(CancelEncounterRequest $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();

        $encounter = Encounter::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('cancel', $encounter);

        $encounter = $this->cancelEncounter->execute($encounter, $request->validated('reason'), $request->user());

        return ApiResponse::success(new EncounterResource($encounter), null, Response::HTTP_OK);
    }

    public function recordVitals(StoreEncounterVitalRequest $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();

        $encounter = Encounter::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('create', EncounterVital::class);

        $vital = $this->recordVitals->execute($encounter, $request->validated(), $request->user());

        return ApiResponse::success(
            new EncounterVitalResource($vital),
            null,
            Response::HTTP_CREATED,
        );
    }

    public function recordDiagnoses(StoreEncounterDiagnosesRequest $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();

        $encounter = Encounter::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('create', EncounterDiagnosis::class);

        $diagnoses = $this->recordDiagnoses->execute($encounter, $request->validated('diagnoses'), $request->user());

        return ApiResponse::success(
            EncounterDiagnosisResource::collection($diagnoses),
            null,
            Response::HTTP_CREATED,
        );
    }

    public function recordProcedures(StoreEncounterProceduresRequest $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();

        $encounter = Encounter::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('create', EncounterProcedure::class);

        $procedures = $this->recordProcedures->execute($encounter, $request->validated('procedures'), $request->user());

        return ApiResponse::success(
            EncounterProcedureResource::collection($procedures),
            null,
            Response::HTTP_CREATED,
        );
    }
}
