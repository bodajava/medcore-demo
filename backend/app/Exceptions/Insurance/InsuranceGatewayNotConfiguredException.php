<?php

declare(strict_types=1);

namespace App\Exceptions\Insurance;

use Symfony\Component\HttpKernel\Exception\HttpException;

class InsuranceGatewayNotConfiguredException extends HttpException
{
    public function __construct(string $message = 'No insurance gateway is configured for this workflow; manual processing is required.', ?\Throwable $previous = null)
    {
        parent::__construct(409, $message, $previous);
    }
}
