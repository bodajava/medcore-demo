<?php

declare(strict_types=1);

namespace App\Exceptions\Admissions;

use App\Exceptions\DomainException;

class BedNotAvailableException extends DomainException
{
    public function __construct(string $message = 'Bed is not available for assignment.')
    {
        parent::__construct($message);
    }

    public function getErrorCode(): string
    {
        return 'BED_NOT_AVAILABLE';
    }

    public function getStatusCode(): int
    {
        return 409;
    }
}
