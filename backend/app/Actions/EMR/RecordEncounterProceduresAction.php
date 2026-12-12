<?php

declare(strict_types=1);

namespace App\Actions\EMR;

use App\Exceptions\Clinical\EMR\SignedEncounterImmutableException;
use App\Models\Encounter;
use App\Models\EncounterProcedure;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RecordEncounterProceduresAction
{
    public function execute(Encounter $encounter, array $procedures, User $user): array
    {
        if (! $encounter->status->isEditable()) {
            throw new SignedEncounterImmutableException('Procedures cannot be changed on signed encounters.');
        }

        return DB::transaction(function () use ($encounter, $procedures, $user) {
            $encounter->procedures()->delete();

            $created = [];

            foreach ($procedures as $procedure) {
                $created[] = EncounterProcedure::query()->create([
                    'encounter_id' => $encounter->id,
                    'code' => $procedure['code'] ?? null,
                    'coding_system' => $procedure['coding_system'] ?? null,
                    'name' => $procedure['name'],
                    'description' => $procedure['description'] ?? null,
                    'performed_at' => $procedure['performed_at'] ?? null,
                    'performed_by' => $procedure['performed_by'] ?? $user->id,
                    'status' => $procedure['status'] ?? 'planned',
                ]);
            }

            $encounter->update(['updated_by' => $user->id]);

            return $created;
        });
    }
}
