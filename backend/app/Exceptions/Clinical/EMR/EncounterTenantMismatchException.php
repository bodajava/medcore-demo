<?php

declare(strict_types=1);

namespace App\Exceptions\Clinical\EMR;

use App\Exceptions\DomainException;

class EncounterTenantMismatchException extends DomainException
{
    public function __construct(string $message = 'The encounter does not belong to the active tenant context.')
    {
        parent::__construct($message);
    }

    public function getErrorCode(): string
    {
        return 'ENCOUNTER_TENANT_MISMATCH';
    }

    public function getStatusCode(): int
    {
        return 403;
    }
}
