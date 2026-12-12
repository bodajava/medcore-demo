<?php

declare(strict_types=1);

namespace App\Exceptions\Import;

use App\Exceptions\DomainException;

class MedicationImportException extends DomainException
{
    public function __construct(string $message = 'The medication import is invalid.', string $errorCode = 'MEDICATION_IMPORT_INVALID')
    {
        $this->errorCode = $errorCode;
        parent::__construct($message);
    }

    protected string $errorCode = 'MEDICATION_IMPORT_INVALID';

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getStatusCode(): int
    {
        return 422;
    }
}
