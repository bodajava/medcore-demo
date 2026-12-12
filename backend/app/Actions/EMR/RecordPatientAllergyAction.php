<?php

declare(strict_types=1);

namespace App\Actions\EMR;

use App\Events\EMR\PatientAllergyChanged;
use App\Models\Patient;
use App\Models\PatientAllergy;
use App\Models\User;
use App\Services\Tenant\TenantService;

class RecordPatientAllergyAction
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function execute(Patient $patient, array $data, User $user): PatientAllergy
    {
        $companyId = $this->tenantService->activeCompanyId();

        $existing = PatientAllergy::withTrashed()
            ->where('company_id', $companyId)
            ->where('patient_id', $patient->id)
            ->where('substance', $data['substance'])
            ->first();

        if ($existing !== null) {
            $existing->restore();

            $existing->update([
                'reaction' => $data['reaction'] ?? $existing->reaction,
                'severity' => $data['severity'] ?? $existing->severity->value,
                'status' => $data['status'] ?? $existing->status->value,
                'onset_date' => $data['onset_date'] ?? $existing->onset_date,
                'recorded_by' => $user->id,
            ]);

            PatientAllergyChanged::dispatch($existing->fresh(), $user, 'updated');

            return $existing->fresh();
        }

        $allergy = PatientAllergy::query()->create([
            'company_id' => $companyId,
            'patient_id' => $patient->id,
            'substance' => $data['substance'],
            'reaction' => $data['reaction'] ?? null,
            'severity' => $data['severity'] ?? 'mild',
            'status' => $data['status'] ?? 'active',
            'onset_date' => $data['onset_date'] ?? null,
            'recorded_by' => $user->id,
        ]);

        PatientAllergyChanged::dispatch($allergy, $user, 'created');

        return $allergy;
    }
}
