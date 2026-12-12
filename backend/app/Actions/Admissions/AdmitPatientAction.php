<?php

declare(strict_types=1);

namespace App\Actions\Admissions;

use App\Exceptions\Admissions\BedCrossTenantException;
use App\Exceptions\Admissions\BedNotAvailableException;
use App\Exceptions\Admissions\PatientAlreadyAdmittedException;
use App\Models\Admission;
use App\Models\Bed;
use App\Models\BedAssignment;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdmitPatientAction
{
    public function execute(
        Patient $patient,
        User $actor,
        int $companyId,
        ?int $branchId,
        array $data
    ): Admission {
        return DB::transaction(function () use ($patient, $actor, $companyId, $branchId, $data) {
            // Check active admission in company
            $existing = Admission::where('company_id', $companyId)
                ->where('patient_id', $patient->id)
                ->whereIn('status', ['admitted', 'transferred'])
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                throw new PatientAlreadyAdmittedException;
            }

            $admissionNumber = 'ADM-'.strtoupper(Str::random(8));

            $admission = Admission::create([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'admission_number' => $admissionNumber,
                'patient_id' => $patient->id,
                'attending_doctor_id' => $data['attending_doctor_id'] ?? null,
                'source' => $data['source'] ?? 'direct',
                'admission_type' => $data['admission_type'] ?? 'inpatient',
                'priority' => $data['priority'] ?? 'routine',
                'status' => 'admitted',
                'admitted_at' => $data['admitted_at'] ?? now(),
                'expected_discharge_at' => $data['expected_discharge_at'] ?? null,
                'reason' => $data['reason'],
                'diagnosis' => $data['diagnosis'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            if (! empty($data['bed_id'])) {
                $bed = Bed::where('id', $data['bed_id'])->lockForUpdate()->first();
                if ($bed === null || $bed->company_id !== $companyId || ($branchId !== null && $bed->branch_id !== null && $bed->branch_id !== $branchId)) {
                    throw new BedCrossTenantException;
                }
                if ($bed->status !== 'available') {
                    throw new BedNotAvailableException;
                }

                BedAssignment::create([
                    'company_id' => $companyId,
                    'branch_id' => $branchId,
                    'admission_id' => $admission->id,
                    'bed_id' => $bed->id,
                    'assigned_at' => $admission->admitted_at,
                    'assignment_type' => 'admission',
                    'reason' => 'Initial admission assignment',
                    'assigned_by' => $actor->id,
                ]);

                $bed->update([
                    'status' => 'occupied',
                    'current_admission_id' => $admission->id,
                ]);
            }

            return $admission->load(['patient', 'attendingDoctor', 'activeBedAssignment.bed.room.ward']);
        });
    }
}
