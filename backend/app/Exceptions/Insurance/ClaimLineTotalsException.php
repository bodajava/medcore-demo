<?php

declare(strict_types=1);

namespace App\Exceptions\Insurance;

use Symfony\Component\HttpKernel\Exception\HttpException;

class ClaimLineTotalsException extends HttpException
{
    public function __construct(string $message = 'Claim line amounts are invalid (approved plus denied must not exceed claimed).', ?\Throwable $previous = null)
    {
        parent::__construct(422, $message, $previous);
    }
}
