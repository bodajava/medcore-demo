<?php

declare(strict_types=1);

namespace App\Listeners\EMR;

use App\Events\EMR\EncounterAmended;
use App\Events\EMR\EncounterCancelled;
use App\Events\EMR\EncounterCreated;
use App\Events\EMR\EncounterSigned;
use App\Events\EMR\PatientAllergyChanged;
use App\Events\EMR\PatientConditionChanged;
use App\Services\Audit\AuditService;

/**
 * Records non-PHI audit entries for EMR lifecycle events.
 *
 * Free-text clinical sections (chief complaint, assessment, plan, ...)
 * are never included in audit metadata.
 */
class EmrAuditListener
{
    public function __construct(private readonly AuditService $audit) {}

    public function onEncounterCreated(EncounterCreated $event): void
    {
        $this->audit->record(
            $event->user,
            'emr.encounter_created',
            'encounter',
            $event->encounter->id,
            $event->encounter->uuid,
            ['encounter_number' => $event->encounter->encounter_number],
        );
    }

    public function onEncounterSigned(EncounterSigned $event): void
    {
        $this->audit->record(
            $event->user,
            'emr.encounter_signed',
            'encounter',
            $event->encounter->id,
            $event->encounter->uuid,
            ['encounter_number' => $event->encounter->encounter_number, 'version' => $event->encounter->version],
        );
    }

    public function onEncounterAmended(EncounterAmended $event): void
    {
        $this->audit->record(
            $event->user,
            'emr.encounter_amended',
            'encounter',
            $event->amended->id,
            $event->amended->uuid,
            [
                'encounter_number' => $event->amended->encounter_number,
                'version' => $event->amended->version,
                'previous_version' => $event->previous->version,
            ],
        );
    }

    public function onEncounterCancelled(EncounterCancelled $event): void
    {
        $this->audit->record(
            $event->user,
            'emr.encounter_cancelled',
            'encounter',
            $event->encounter->id,
            $event->encounter->uuid,
            ['encounter_number' => $event->encounter->encounter_number],
        );
    }

    public function onAllergyChanged(PatientAllergyChanged $event): void
    {
        $this->audit->record(
            $event->user,
            'emr.allergy_'.$event->action,
            'patient_allergy',
            $event->allergy->id,
            null,
            ['substance' => $event->allergy->substance],
        );
    }

    public function onConditionChanged(PatientConditionChanged $event): void
    {
        $this->audit->record(
            $event->user,
            'emr.condition_'.$event->action,
            'patient_chronic_condition',
            $event->condition->id,
            null,
            ['name' => $event->condition->name],
        );
    }
}
