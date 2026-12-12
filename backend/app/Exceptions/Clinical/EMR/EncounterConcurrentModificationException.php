<?php

declare(strict_types=1);

namespace App\Exceptions\Clinical\EMR;

use App\Exceptions\DomainException;

class EncounterConcurrentModificationException extends DomainException
{
    public function __construct(string $message = 'The encounter was modified by another user; refresh and retry.')
    {
        parent::__construct($message);
    }

    public function getErrorCode(): string
    {
        return 'ENCOUNTER_CONCURRENT_MODIFICATION';
    }

    public function getStatusCode(): int
    {
        return 409;
    }
}
