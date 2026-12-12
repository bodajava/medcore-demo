<?php

declare(strict_types=1);

namespace App\Actions\EMR;

use App\Enums\EncounterStatus;
use App\Exceptions\Clinical\EMR\EncounterInvalidTransitionException;
use App\Exceptions\Clinical\EMR\SignedEncounterImmutableException;
use App\Models\Encounter;
use App\Models\User;

class UpdateEncounterAction
{
    public function execute(Encounter $encounter, array $data, User $user): Encounter
    {
        if (! $encounter->status->isEditable()) {
            throw new SignedEncounterImmutableException;
        }

        $targetStatus = isset($data['status']) ? EncounterStatus::from($data['status']) : $encounter->status;

        if ($targetStatus !== $encounter->status) {
            if ($targetStatus !== EncounterStatus::Draft && $targetStatus !== EncounterStatus::InProgress) {
                throw new EncounterInvalidTransitionException('An encounter can only move between draft and in-progress while editing.');
            }
        }

        $encounter->update([
            'status' => $targetStatus->value,
            'type' => $data['type'] ?? $encounter->type->value,
            'chief_complaint' => $data['chief_complaint'] ?? $encounter->chief_complaint,
            'history_of_present_illness' => $data['history_of_present_illness'] ?? $encounter->history_of_present_illness,
            'examination_summary' => $data['examination_summary'] ?? $encounter->examination_summary,
            'assessment' => $data['assessment'] ?? $encounter->assessment,
            'plan' => $data['plan'] ?? $encounter->plan,
            'started_at' => $data['started_at'] ?? $encounter->started_at,
            'ended_at' => $data['ended_at'] ?? $encounter->ended_at,
            'updated_by' => $user->id,
        ]);

        return $encounter->fresh();
    }
}
