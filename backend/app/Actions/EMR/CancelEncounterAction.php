<?php

declare(strict_types=1);

namespace App\Actions\EMR;

use App\Enums\EncounterStatus;
use App\Events\EMR\EncounterCancelled;
use App\Exceptions\Clinical\EMR\EncounterInvalidTransitionException;
use App\Models\Encounter;
use App\Models\User;

class CancelEncounterAction
{
    public function execute(Encounter $encounter, string $reason, User $user): Encounter
    {
        if ($encounter->status->isTerminal()) {
            throw new EncounterInvalidTransitionException('Terminal encounters cannot be cancelled.');
        }

        $encounter->update([
            'status' => EncounterStatus::Cancelled->value,
            'ended_at' => now(),
            'updated_by' => $user->id,
        ]);

        EncounterCancelled::dispatch($encounter->fresh(), $user, $reason);

        return $encounter->fresh();
    }
}
