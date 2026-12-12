<?php

declare(strict_types=1);

namespace App\Actions\EMR;

use App\Events\EMR\PatientConditionChanged;
use App\Models\PatientChronicCondition;
use App\Models\User;

class UpdatePatientChronicConditionAction
{
    public function execute(PatientChronicCondition $condition, array $data, User $user): PatientChronicCondition
    {
        $condition->update([
            'code' => $data['code'] ?? $condition->code,
            'coding_system' => $data['coding_system'] ?? $condition->coding_system,
            'diagnosed_on' => $data['diagnosed_on'] ?? $condition->diagnosed_on,
            'status' => $data['status'] ?? $condition->status->value,
            'notes' => $data['notes'] ?? $condition->notes,
            'recorded_by' => $user->id,
        ]);

        PatientConditionChanged::dispatch($condition->fresh(), $user, 'updated');

        return $condition->fresh();
    }
}
