<?php

declare(strict_types=1);

namespace App\Actions\EMR;

use App\Enums\EncounterStatus;
use App\Events\EMR\EncounterAmended;
use App\Exceptions\Clinical\EMR\EncounterInvalidTransitionException;
use App\Models\Encounter;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AmendEncounterAction
{
    public function execute(Encounter $encounter, array $data, User $user): Encounter
    {
        if ($encounter->status !== EncounterStatus::Signed) {
            throw new EncounterInvalidTransitionException('Only signed encounters can be amended.');
        }

        return DB::transaction(function () use ($encounter, $data, $user) {
            Encounter::query()->whereKey($encounter->id)->lockForUpdate()->firstOrFail();

            $amendment = Encounter::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $encounter->company_id,
                'branch_id' => $encounter->branch_id,
                'patient_id' => $encounter->patient_id,
                'doctor_id' => $data['doctor_id'] ?? $encounter->doctor_id,
                'appointment_id' => $encounter->appointment_id,
                'admission_id' => $encounter->admission_id,
                'amended_from_id' => $encounter->id,
                'encounter_number' => $encounter->encounter_number,
                'type' => $data['type'] ?? $encounter->type->value,
                'status' => EncounterStatus::Signed->value,
                'chief_complaint' => $data['chief_complaint'] ?? $encounter->chief_complaint,
                'history_of_present_illness' => $data['history_of_present_illness'] ?? $encounter->history_of_present_illness,
                'examination_summary' => $data['examination_summary'] ?? $encounter->examination_summary,
                'assessment' => $data['assessment'] ?? $encounter->assessment,
                'plan' => $data['plan'] ?? $encounter->plan,
                'started_at' => $encounter->started_at,
                'ended_at' => now(),
                'signed_at' => now(),
                'signed_by' => $user->id,
                'version' => $encounter->version + 1,
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            $this->copyDiagnoses($encounter, $amendment, $user);
            $this->copyVitals($encounter, $amendment, $user);
            $this->copyProcedures($encounter, $amendment, $user);

            EncounterAmended::dispatch($amendment->fresh(), $encounter->fresh(), $user);

            return $amendment->fresh()->load(['patient', 'doctor', 'vitals', 'diagnoses', 'procedures']);
        });
    }

    private function copyDiagnoses(Encounter $source, Encounter $target, User $user): void
    {
        foreach ($source->diagnoses as $diagnosis) {
            $target->diagnoses()->create([
                'code' => $diagnosis->code,
                'coding_system' => $diagnosis->coding_system,
                'description' => $diagnosis->description,
                'type' => $diagnosis->type->value,
                'is_primary' => $diagnosis->is_primary,
                'diagnosed_at' => $diagnosis->diagnosed_at,
                'diagnosed_by' => $diagnosis->diagnosed_by,
            ]);
        }
    }

    private function copyVitals(Encounter $source, Encounter $target, User $user): void
    {
        foreach ($source->vitals as $vital) {
            $target->vitals()->create([
                'temperature' => $vital->temperature,
                'pulse' => $vital->pulse,
                'respiratory_rate' => $vital->respiratory_rate,
                'systolic_bp' => $vital->systolic_bp,
                'diastolic_bp' => $vital->diastolic_bp,
                'spo2' => $vital->spo2,
                'weight' => $vital->weight,
                'height' => $vital->height,
                'bmi' => $vital->bmi,
                'pain_score' => $vital->pain_score,
                'recorded_at' => $vital->recorded_at,
                'recorded_by' => $vital->recorded_by,
                'source' => $vital->source->value,
            ]);
        }
    }

    private function copyProcedures(Encounter $source, Encounter $target, User $user): void
    {
        foreach ($source->procedures as $procedure) {
            $target->procedures()->create([
                'code' => $procedure->code,
                'coding_system' => $procedure->coding_system,
                'name' => $procedure->name,
                'description' => $procedure->description,
                'performed_at' => $procedure->performed_at,
                'performed_by' => $procedure->performed_by,
                'status' => $procedure->status->value,
            ]);
        }
    }
}
