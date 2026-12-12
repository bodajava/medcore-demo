<?php

declare(strict_types=1);

namespace App\Exceptions\Clinical\EMR;

use App\Exceptions\DomainException;

class EncounterInvalidTransitionException extends DomainException
{
    public function __construct(string $message = 'Encounter state does not allow this operation.')
    {
        parent::__construct($message);
    }

    public function getErrorCode(): string
    {
        return 'ENCOUNTER_INVALID_TRANSITION';
    }

    public function getStatusCode(): int
    {
        return 409;
    }
}
