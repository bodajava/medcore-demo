<?php

declare(strict_types=1);

namespace App\Actions\EMR;

use App\Enums\EncounterStatus;
use App\Events\EMR\EncounterSigned;
use App\Exceptions\Clinical\EMR\EncounterInvalidTransitionException;
use App\Models\Encounter;
use App\Models\User;

class SignEncounterAction
{
    public function execute(Encounter $encounter, User $user): Encounter
    {
        if ($encounter->status->isTerminal()) {
            throw new EncounterInvalidTransitionException('Terminal encounters cannot be signed.');
        }

        $encounter->update([
            'status' => EncounterStatus::Signed->value,
            'signed_at' => now(),
            'signed_by' => $user->id,
            'ended_at' => $encounter->ended_at ?? now(),
            'updated_by' => $user->id,
        ]);

        EncounterSigned::dispatch($encounter->fresh(), $user);

        return $encounter->fresh()->load(['patient', 'doctor', 'vitals', 'diagnoses', 'procedures']);
    }
}
