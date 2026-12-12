<?php

declare(strict_types=1);

namespace App\Actions\EMR;

use App\Actions\EMR\Concerns\ValidatesEncounterRelations;
use App\Enums\EncounterStatus;
use App\Events\EMR\EncounterCreated;
use App\Models\Admission;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\Patient;
use App\Models\User;
use App\Services\Tenant\TenantService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateEncounterAction
{
    use ValidatesEncounterRelations;

    public function __construct(private readonly TenantService $tenantService) {}

    public function execute(array $data, User $user): Encounter
    {
        $companyId = $this->tenantService->activeCompanyId();
        $branchId = $this->tenantService->activeBranchId();

        return DB::transaction(function () use ($data, $user, $companyId, $branchId) {
            $patient = Patient::query()->findOrFail($data['patient_id']);
            $this->ensurePatientInCompany($patient, $companyId);

            $doctor = isset($data['doctor_id']) ? Doctor::query()->find($data['doctor_id']) : null;
            $this->ensureDoctorInCompany($doctor, $companyId);

            $appointment = isset($data['appointment_id']) ? Appointment::query()->find($data['appointment_id']) : null;
            $this->ensureAppointmentMatchesPatient($appointment, $patient->id);

            $admission = isset($data['admission_id']) ? Admission::query()->find($data['admission_id']) : null;
            $this->ensureAdmissionMatchesPatient($admission, $patient->id);

            $encounterNumber = $this->nextEncounterNumber($companyId);

            $encounter = Encounter::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'patient_id' => $patient->id,
                'doctor_id' => $doctor?->id,
                'appointment_id' => $appointment?->id,
                'admission_id' => $admission?->id,
                'encounter_number' => $encounterNumber,
                'type' => $data['type'],
                'status' => EncounterStatus::Draft->value,
                'chief_complaint' => $data['chief_complaint'] ?? null,
                'history_of_present_illness' => $data['history_of_present_illness'] ?? null,
                'examination_summary' => $data['examination_summary'] ?? null,
                'assessment' => $data['assessment'] ?? null,
                'plan' => $data['plan'] ?? null,
                'started_at' => $data['started_at'] ?? now(),
                'version' => 1,
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            EncounterCreated::dispatch($encounter, $user);

            return $encounter->load(['patient', 'doctor', 'appointment', 'admission']);
        });
    }

    private function nextEncounterNumber(int $companyId): string
    {
        Company::query()->whereKey($companyId)->lockForUpdate()->firstOrFail();

        $next = (int) Encounter::query()->where('company_id', $companyId)->max('id') + 1;

        return 'ENC-'.str_pad((string) $next, 8, '0', STR_PAD_LEFT);
    }
}
