<?php

declare(strict_types=1);

namespace App\Exceptions\Insurance;

use Symfony\Component\HttpKernel\Exception\HttpException;

class RemittanceAlreadyAppliedException extends HttpException
{
    public function __construct(string $message = 'This remittance (or claim within it) has already been applied.', ?\Throwable $previous = null)
    {
        parent::__construct(409, $message, $previous);
    }
}
