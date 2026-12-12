<?php

declare(strict_types=1);

namespace App\Exceptions\Insurance;

use Symfony\Component\HttpKernel\Exception\HttpException;

class DuplicateActiveClaimException extends HttpException
{
    public function __construct(string $message = 'An active insurance claim already exists for this invoice.', ?\Throwable $previous = null)
    {
        parent::__construct(409, $message, $previous);
    }
}
