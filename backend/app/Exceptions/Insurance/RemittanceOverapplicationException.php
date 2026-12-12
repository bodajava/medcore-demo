<?php

declare(strict_types=1);

namespace App\Exceptions\Insurance;

use Symfony\Component\HttpKernel\Exception\HttpException;

class RemittanceOverapplicationException extends HttpException
{
    public function __construct(string $message = 'Remittance application exceeds the approved claim amount.', ?\Throwable $previous = null)
    {
        parent::__construct(409, $message, $previous);
    }
}
