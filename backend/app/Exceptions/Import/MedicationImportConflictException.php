<?php

declare(strict_types=1);

namespace App\Exceptions\Import;

use App\Exceptions\DomainException;

class MedicationImportConflictException extends DomainException
{
    public function getErrorCode(): string
    {
        return 'MEDICATION_IMPORT_CONFLICT';
    }

    public function getStatusCode(): int
    {
        return 409;
    }
}
