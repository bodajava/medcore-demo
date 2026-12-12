<?php

declare(strict_types=1);

namespace App\Actions\Telemedicine;

use App\Actions\EMR\CreateEncounterAction;
use App\Actions\EMR\UpdateEncounterAction;
use App\Enums\EncounterStatus;
use App\Enums\EncounterType;
use App\Models\Consultation;
use App\Models\Encounter;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Reads and persists the clinical note (SOAP) of a telemedicine consultation
 * on the linked EMR encounter. If no encounter exists for the consultation's
 * appointment yet, a telemedicine-type encounter is created so the note becomes
 * part of the patient's permanent record.
 */
class SaveConsultationNotesAction
{
    public function __construct(
        private readonly CreateEncounterAction $createEncounter,
        private readonly UpdateEncounterAction $updateEncounter,
    ) {}

    public function show(Consultation $consultation): ?Encounter
    {
        return $this->findEncounter($consultation);
    }

    public function save(Consultation $consultation, array $data, User $user): Encounter
    {
        $encounter = $this->findEncounter($consultation);

        if (! $encounter instanceof Encounter) {
            return $this->createEncounter->execute([
                'patient_id' => $consultation->patient_id,
                'doctor_id' => $consultation->doctor_id,
                'appointment_id' => $consultation->appointment_id,
                'type' => EncounterType::Telemedicine->value,
                'chief_complaint' => $data['chief_complaint'] ?? null,
                'history_of_present_illness' => $data['history_of_present_illness'] ?? null,
                'examination_summary' => $data['examination_summary'] ?? null,
                'assessment' => $data['assessment'] ?? null,
                'plan' => $data['plan'] ?? null,
                'started_at' => $consultation->started_at ?? now(),
            ], $user);
        }

        if ($encounter->status === EncounterStatus::Draft || $encounter->status === EncounterStatus::InProgress) {
            return $this->updateEncounter->execute($encounter, [
                'status' => EncounterStatus::InProgress->value,
                'chief_complaint' => $data['chief_complaint'] ?? $encounter->chief_complaint,
                'history_of_present_illness' => $data['history_of_present_illness'] ?? $encounter->history_of_present_illness,
                'examination_summary' => $data['examination_summary'] ?? $encounter->examination_summary,
                'assessment' => $data['assessment'] ?? $encounter->assessment,
                'plan' => $data['plan'] ?? $encounter->plan,
                'ended_at' => $data['ended_at'] ?? $encounter->ended_at,
            ], $user);
        }

        // Signed / amended / cancelled encounters are immutable; the UI should
        // treat this as a 409 and stop editing.
        return $this->updateEncounter->execute($encounter, $data, $user);
    }

    private function findEncounter(Consultation $consultation): ?Encounter
    {
        return Encounter::query()
            ->where('company_id', $consultation->company_id)
            ->where('appointment_id', $consultation->appointment_id)
            ->whereIn('status', [
                EncounterStatus::Draft->value,
                EncounterStatus::InProgress->value,
                EncounterStatus::Signed->value,
                EncounterStatus::Amended->value,
            ])
            ->latest('id')
            ->first();
    }
}
