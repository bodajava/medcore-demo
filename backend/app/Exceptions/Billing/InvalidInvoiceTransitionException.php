<?php

declare(strict_types=1);

namespace App\Exceptions\Billing;

use Symfony\Component\HttpKernel\Exception\HttpException;

class InvalidInvoiceTransitionException extends HttpException
{
    public function __construct(string $message = 'Invalid invoice state transition.', ?\Throwable $previous = null)
    {
        parent::__construct(409, $message, $previous);
    }
}
