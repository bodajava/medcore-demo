<?php

declare(strict_types=1);

namespace App\Exceptions\Clinical\EMR;

use App\Exceptions\DomainException;

class SignedEncounterImmutableException extends DomainException
{
    public function __construct(string $message = 'Signed encounters are immutable; create an amendment instead.')
    {
        parent::__construct($message);
    }

    public function getErrorCode(): string
    {
        return 'ENCOUNTER_SIGNED_IMMUTABLE';
    }

    public function getStatusCode(): int
    {
        return 409;
    }
}
