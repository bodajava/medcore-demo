<?php

declare(strict_types=1);

namespace App\Exceptions\Clinical\EMR;

use App\Exceptions\DomainException;

class DiagnosisPrimaryConflictException extends DomainException
{
    public function __construct(string $message = 'The encounter already has a primary diagnosis.')
    {
        parent::__construct($message);
    }

    public function getErrorCode(): string
    {
        return 'ENCOUNTER_PRIMARY_DIAGNOSIS_CONFLICT';
    }

    public function getStatusCode(): int
    {
        return 409;
    }
}
