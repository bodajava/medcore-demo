<?php

declare(strict_types=1);

namespace App\Exceptions\Admissions;

use App\Exceptions\DomainException;

class PatientAlreadyAdmittedException extends DomainException
{
    public function __construct(string $message = 'Patient already has an active admission.')
    {
        parent::__construct($message);
    }

    public function getErrorCode(): string
    {
        return 'PATIENT_ALREADY_ADMITTED';
    }

    public function getStatusCode(): int
    {
        return 409;
    }
}
