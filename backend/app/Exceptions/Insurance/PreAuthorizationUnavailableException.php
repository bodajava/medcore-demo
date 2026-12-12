<?php

declare(strict_types=1);

namespace App\Exceptions\Insurance;

use Symfony\Component\HttpKernel\Exception\HttpException;

class PreAuthorizationUnavailableException extends HttpException
{
    public function __construct(string $message = 'A valid pre-authorization is required and not available.', ?\Throwable $previous = null)
    {
        parent::__construct(422, $message, $previous);
    }
}
