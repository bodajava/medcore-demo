<?php

declare(strict_types=1);

namespace App\Exceptions\Admissions;

use App\Exceptions\DomainException;

class InvalidBedTransferException extends DomainException
{
    public function __construct(string $message = 'Cannot transfer patient to the current bed.')
    {
        parent::__construct($message);
    }

    public function getErrorCode(): string
    {
        return 'INVALID_BED_TRANSFER';
    }

    public function getStatusCode(): int
    {
        return 422;
    }
}
