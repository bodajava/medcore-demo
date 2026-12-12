<?php

declare(strict_types=1);

namespace App\Actions\EMR;

use App\Exceptions\Clinical\EMR\SignedEncounterImmutableException;
use App\Models\Encounter;
use App\Models\EncounterVital;
use App\Models\User;

class RecordEncounterVitalsAction
{
    public function execute(Encounter $encounter, array $data, User $user): EncounterVital
    {
        if (! $encounter->status->isEditable()) {
            throw new SignedEncounterImmutableException('Vitals cannot be recorded on signed encounters.');
        }

        $weight = isset($data['weight']) ? (float) $data['weight'] : null;
        $height = isset($data['height']) ? (float) $data['height'] : null;

        return $encounter->vitals()->create([
            'temperature' => $data['temperature'] ?? null,
            'pulse' => $data['pulse'] ?? null,
            'respiratory_rate' => $data['respiratory_rate'] ?? null,
            'systolic_bp' => $data['systolic_bp'] ?? null,
            'diastolic_bp' => $data['diastolic_bp'] ?? null,
            'spo2' => $data['spo2'] ?? null,
            'weight' => $weight,
            'height' => $height,
            'bmi' => $this->calculateBmi($weight, $height),
            'pain_score' => $data['pain_score'] ?? null,
            'recorded_at' => $data['recorded_at'] ?? now(),
            'recorded_by' => $user->id,
            'source' => $data['source'] ?? 'doctor',
        ]);
    }

    private function calculateBmi(?float $weight, ?float $height): ?float
    {
        if ($weight === null || $height === null || $height <= 0) {
            return null;
        }

        return round($weight / (($height / 100) ** 2), 1);
    }
}
