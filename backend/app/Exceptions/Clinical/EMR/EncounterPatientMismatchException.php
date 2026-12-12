<?php

declare(strict_types=1);

namespace App\Exceptions\Clinical\EMR;

use App\Exceptions\DomainException;

class EncounterPatientMismatchException extends DomainException
{
    public function __construct(string $message = 'Appointment, admission or doctor does not belong to this patient.')
    {
        parent::__construct($message);
    }

    public function getErrorCode(): string
    {
        return 'ENCOUNTER_PATIENT_MISMATCH';
    }

    public function getStatusCode(): int
    {
        return 422;
    }
}
