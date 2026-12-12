<?php

declare(strict_types=1);

namespace App\Exceptions\Insurance;

use Symfony\Component\HttpKernel\Exception\HttpException;

class InvalidRemittanceTransitionException extends HttpException
{
    public function __construct(string $message = 'Invalid remittance state transition.', ?\Throwable $previous = null)
    {
        parent::__construct(409, $message, $previous);
    }
}
