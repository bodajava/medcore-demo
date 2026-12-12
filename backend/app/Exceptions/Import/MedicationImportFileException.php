<?php

declare(strict_types=1);

namespace App\Exceptions\Import;

use App\Exceptions\DomainException;

class MedicationImportFileException extends DomainException
{
    public function getErrorCode(): string
    {
        return 'MEDICATION_IMPORT_FILE_INVALID';
    }

    public function getStatusCode(): int
    {
        return 422;
    }
}
