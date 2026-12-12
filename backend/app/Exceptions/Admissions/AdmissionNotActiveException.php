<?php

declare(strict_types=1);

namespace App\Exceptions\Admissions;

use App\Exceptions\DomainException;

class AdmissionNotActiveException extends DomainException
{
    public function __construct(string $message = 'Operation requires an active admission.')
    {
        parent::__construct($message);
    }

    public function getErrorCode(): string
    {
        return 'ADMISSION_NOT_ACTIVE';
    }

    public function getStatusCode(): int
    {
        return 422;
    }
}
