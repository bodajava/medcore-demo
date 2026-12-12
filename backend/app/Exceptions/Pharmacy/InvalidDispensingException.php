<?php

declare(strict_types=1);

namespace App\Exceptions\Pharmacy;

use Symfony\Component\HttpKernel\Exception\HttpException;

class InvalidDispensingException extends HttpException
{
    public function __construct(string $message = 'Invalid dispensing operation.', ?\Throwable $previous = null)
    {
        parent::__construct(409, $message, $previous);
    }
}
