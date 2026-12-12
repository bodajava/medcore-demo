<?php

declare(strict_types=1);

namespace App\Services\Clinical;

use App\Models\Admission;
use App\Models\Appointment;
use App\Models\Encounter;
use App\Models\LabOrder;
use App\Models\Patient;
use App\Models\PatientAllergy;
use App\Models\PatientChronicCondition;
use App\Models\Prescription;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Builds the unified, read-only patient medical timeline.
 *
 * Every item carries a typed, display-only payload; it never contains
 * free-text clinical narrative (no PHI) so it is safe to serialize and log.
 */
class PatientTimelineService
{
    /**
     * @return Collection<int, array{id: string, type: string, timestamp: string, title: string, subtitle: ?string, metadata: array<string, mixed>}>
     */
    public function forPatient(Patient $patient, int $limit = 50): Collection
    {
        $items = collect()
            ->concat($this->encounterItems($patient))
            ->concat($this->admissionItems($patient))
            ->concat($this->appointmentItems($patient))
            ->concat($this->prescriptionItems($patient))
            ->concat($this->labOrderItems($patient))
            ->concat($this->allergyItems($patient))
            ->concat($this->conditionItems($patient))
            ->sortByDesc('timestamp')
            ->values();

        return $items->take($limit);
    }

    private function encounterItems(Patient $patient): Collection
    {
        return Encounter::query()
            ->where('patient_id', $patient->id)
            ->orderByDesc('started_at')
            ->limit(200)
            ->get()
            ->map(fn (Encounter $e) => [
                'id' => $e->uuid,
                'type' => 'encounter',
                'timestamp' => $this->timestamp($e->started_at ?? $e->created_at),
                'title' => 'Encounter '.$e->encounter_number,
                'subtitle' => $e->status->value,
                'metadata' => [
                    'encounter_number' => $e->encounter_number,
                    'type' => $e->type->value,
                    'status' => $e->status->value,
                    'version' => $e->version,
                ],
            ]);
    }

    private function admissionItems(Patient $patient): Collection
    {
        return Admission::query()
            ->where('patient_id', $patient->id)
            ->orderByDesc('admitted_at')
            ->limit(100)
            ->get()
            ->map(fn (Admission $a) => [
                'id' => $a->uuid,
                'type' => 'admission',
                'timestamp' => $this->timestamp($a->admitted_at ?? $a->created_at),
                'title' => 'Admission '.$a->admission_number,
                'subtitle' => $a->status,
                'metadata' => [
                    'admission_number' => $a->admission_number,
                    'status' => $a->status,
                    'admission_type' => $a->admission_type,
                ],
            ]);
    }

    private function appointmentItems(Patient $patient): Collection
    {
        return Appointment::query()
            ->where('patient_id', $patient->id)
            ->orderByDesc('appointment_date')
            ->limit(100)
            ->get()
            ->map(fn (Appointment $a) => [
                'id' => $a->uuid,
                'type' => 'appointment',
                'timestamp' => $this->timestamp($this->appointmentTimestamp($a)),
                'title' => 'Appointment '.$a->appointment_number,
                'subtitle' => $a->status->value,
                'metadata' => [
                    'appointment_number' => $a->appointment_number,
                    'status' => $a->status->value,
                    'type' => $a->type->value,
                ],
            ]);
    }

    private function prescriptionItems(Patient $patient): Collection
    {
        return Prescription::query()
            ->where('patient_id', $patient->id)
            ->orderByDesc('created_at')
            ->limit(100)
            ->get()
            ->map(fn (Prescription $p) => [
                'id' => $p->uuid,
                'type' => 'prescription',
                'timestamp' => $this->timestamp($p->created_at),
                'title' => 'Prescription '.$p->prescription_number,
                'subtitle' => $p->status->value,
                'metadata' => [
                    'prescription_number' => $p->prescription_number,
                    'status' => $p->status->value,
                ],
            ]);
    }

    private function labOrderItems(Patient $patient): Collection
    {
        return LabOrder::query()
            ->where('patient_id', $patient->id)
            ->orderByDesc('ordered_at')
            ->limit(100)
            ->get()
            ->map(fn (LabOrder $l) => [
                'id' => $l->uuid,
                'type' => 'lab_order',
                'timestamp' => $this->timestamp($l->ordered_at ?? $l->created_at),
                'title' => 'Lab Order '.$l->order_number,
                'subtitle' => $l->status,
                'metadata' => [
                    'order_number' => $l->order_number,
                    'status' => $l->status,
                ],
            ]);
    }

    private function allergyItems(Patient $patient): Collection
    {
        return PatientAllergy::query()
            ->withTrashed()
            ->where('patient_id', $patient->id)
            ->orderByDesc('updated_at')
            ->limit(100)
            ->get()
            ->map(fn (PatientAllergy $a) => [
                'id' => (string) $a->id,
                'type' => 'allergy',
                'timestamp' => $this->timestamp($a->updated_at ?? $a->created_at),
                'title' => 'Allergy recorded',
                'subtitle' => $a->substance,
                'metadata' => [
                    'substance' => $a->substance,
                    'severity' => $a->severity->value,
                    'status' => $a->status->value,
                ],
            ]);
    }

    private function conditionItems(Patient $patient): Collection
    {
        return PatientChronicCondition::query()
            ->withTrashed()
            ->where('patient_id', $patient->id)
            ->orderByDesc('updated_at')
            ->limit(100)
            ->get()
            ->map(fn (PatientChronicCondition $c) => [
                'id' => (string) $c->id,
                'type' => 'chronic_condition',
                'timestamp' => $this->timestamp($c->updated_at ?? $c->created_at),
                'title' => 'Chronic condition recorded',
                'subtitle' => $c->name,
                'metadata' => [
                    'name' => $c->name,
                    'status' => $c->status->value,
                ],
            ]);
    }

    private function appointmentTimestamp(Appointment $appointment): CarbonImmutable
    {
        $date = $appointment->appointment_date;

        if ($date === null) {
            return CarbonImmutable::parse($appointment->created_at);
        }

        if ($appointment->start_at !== null && preg_match('/\d{2}:\d{2}/', $appointment->start_at, $m) === 1) {
            return CarbonImmutable::parse($date->toDateString().' '.$m[0]);
        }

        return CarbonImmutable::parse($date);
    }

    private function timestamp(mixed $value): string
    {
        if ($value instanceof CarbonImmutable) {
            return $value->toIso8601String();
        }

        return CarbonImmutable::parse($value)->toIso8601String();
    }
}
