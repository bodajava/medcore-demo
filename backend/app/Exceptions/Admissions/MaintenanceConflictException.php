<?php

declare(strict_types=1);

namespace App\Exceptions\Admissions;

use App\Exceptions\DomainException;

class MaintenanceConflictException extends DomainException
{
    public function __construct(string $message = 'Room or bed has active occupancy conflict with maintenance.')
    {
        parent::__construct($message);
    }

    public function getErrorCode(): string
    {
        return 'MAINTENANCE_CONFLICT';
    }

    public function getStatusCode(): int
    {
        return 409;
    }
}
