<?php

declare(strict_types=1);

namespace App\Actions\EMR;

use App\Exceptions\Clinical\EMR\DiagnosisPrimaryConflictException;
use App\Exceptions\Clinical\EMR\SignedEncounterImmutableException;
use App\Models\Encounter;
use App\Models\EncounterDiagnosis;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RecordEncounterDiagnosesAction
{
    public function execute(Encounter $encounter, array $diagnoses, User $user): array
    {
        if (! $encounter->status->isEditable()) {
            throw new SignedEncounterImmutableException('Diagnoses cannot be changed on signed encounters.');
        }

        $primaryCount = collect($diagnoses)->where('is_primary', true)->count();

        if ($primaryCount > 1) {
            throw new DiagnosisPrimaryConflictException('Only one primary diagnosis is allowed per encounter.');
        }

        return DB::transaction(function () use ($encounter, $diagnoses, $user) {
            $encounter->diagnoses()->delete();

            $created = [];

            foreach ($diagnoses as $diagnosis) {
                $created[] = EncounterDiagnosis::query()->create([
                    'encounter_id' => $encounter->id,
                    'code' => $diagnosis['code'] ?? null,
                    'coding_system' => $diagnosis['coding_system'] ?? null,
                    'description' => $diagnosis['description'],
                    'type' => $diagnosis['type'] ?? 'provisional',
                    'is_primary' => (bool) ($diagnosis['is_primary'] ?? false),
                    'diagnosed_at' => $diagnosis['diagnosed_at'] ?? now(),
                    'diagnosed_by' => $user->id,
                ]);
            }

            $encounter->update(['updated_by' => $user->id]);

            return $created;
        });
    }
}
