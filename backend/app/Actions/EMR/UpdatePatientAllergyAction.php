<?php

declare(strict_types=1);

namespace App\Actions\EMR;

use App\Events\EMR\PatientAllergyChanged;
use App\Models\PatientAllergy;
use App\Models\User;

class UpdatePatientAllergyAction
{
    public function execute(PatientAllergy $allergy, array $data, User $user): PatientAllergy
    {
        $allergy->update([
            'reaction' => $data['reaction'] ?? $allergy->reaction,
            'severity' => $data['severity'] ?? $allergy->severity->value,
            'status' => $data['status'] ?? $allergy->status->value,
            'onset_date' => $data['onset_date'] ?? $allergy->onset_date,
            'recorded_by' => $user->id,
        ]);

        PatientAllergyChanged::dispatch($allergy->fresh(), $user, 'updated');

        return $allergy->fresh();
    }
}
