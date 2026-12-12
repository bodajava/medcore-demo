<?php

declare(strict_types=1);

namespace App\Exceptions\Admissions;

use App\Exceptions\DomainException;

class BedCrossTenantException extends DomainException
{
    public function __construct(string $message = 'Bed does not belong to the active company/branch.')
    {
        parent::__construct($message);
    }

    public function getErrorCode(): string
    {
        return 'BED_CROSS_TENANT';
    }

    public function getStatusCode(): int
    {
        return 403;
    }
}
