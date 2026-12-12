<?php

declare(strict_types=1);

namespace App\Exceptions\Import;

use App\Exceptions\DomainException;

class MedicationImportTransitionException extends DomainException
{
    public function getErrorCode(): string
    {
        return 'MEDICATION_IMPORT_INVALID_TRANSITION';
    }

    public function getStatusCode(): int
    {
        return 409;
    }
}
