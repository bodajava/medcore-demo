<?php

declare(strict_types=1);

namespace App\Exceptions\Accounting;

use Symfony\Component\HttpKernel\Exception\HttpException;

class ClosedAccountingPeriodException extends HttpException
{
    public function __construct(string $message = 'Journal entries cannot be posted into a closed accounting period.', ?\Throwable $previous = null)
    {
        parent::__construct(409, $message, $previous);
    }
}
