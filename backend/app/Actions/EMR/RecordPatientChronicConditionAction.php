<?php

declare(strict_types=1);

namespace App\Actions\EMR;

use App\Events\EMR\PatientConditionChanged;
use App\Models\Patient;
use App\Models\PatientChronicCondition;
use App\Models\User;
use App\Services\Tenant\TenantService;

class RecordPatientChronicConditionAction
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function execute(Patient $patient, array $data, User $user): PatientChronicCondition
    {
        $companyId = $this->tenantService->activeCompanyId();

        $existing = PatientChronicCondition::withTrashed()
            ->where('company_id', $companyId)
            ->where('patient_id', $patient->id)
            ->where('name', $data['name'])
            ->first();

        if ($existing !== null) {
            $existing->restore();

            $existing->update([
                'code' => $data['code'] ?? $existing->code,
                'coding_system' => $data['coding_system'] ?? $existing->coding_system,
                'diagnosed_on' => $data['diagnosed_on'] ?? $existing->diagnosed_on,
                'status' => $data['status'] ?? $existing->status->value,
                'notes' => $data['notes'] ?? $existing->notes,
                'recorded_by' => $user->id,
            ]);

            PatientConditionChanged::dispatch($existing->fresh(), $user, 'updated');

            return $existing->fresh();
        }

        $condition = PatientChronicCondition::query()->create([
            'company_id' => $companyId,
            'patient_id' => $patient->id,
            'code' => $data['code'] ?? null,
            'coding_system' => $data['coding_system'] ?? null,
            'name' => $data['name'],
            'diagnosed_on' => $data['diagnosed_on'] ?? null,
            'status' => $data['status'] ?? 'active',
            'notes' => $data['notes'] ?? null,
            'recorded_by' => $user->id,
        ]);

        PatientConditionChanged::dispatch($condition, $user, 'created');

        return $condition;
    }
}
