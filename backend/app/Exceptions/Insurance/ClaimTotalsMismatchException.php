<?php

declare(strict_types=1);

namespace App\Exceptions\Insurance;

use Symfony\Component\HttpKernel\Exception\HttpException;

class ClaimTotalsMismatchException extends HttpException
{
    public function __construct(string $message = 'Claim totals are inconsistent with the derived line items.', ?\Throwable $previous = null)
    {
        parent::__construct(422, $message, $previous);
    }
}
