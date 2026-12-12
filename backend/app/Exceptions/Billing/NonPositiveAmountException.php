<?php

declare(strict_types=1);

namespace App\Exceptions\Billing;

use Symfony\Component\HttpKernel\Exception\HttpException;

class NonPositiveAmountException extends HttpException
{
    public function __construct(string $message = 'Amount must be greater than zero.', ?\Throwable $previous = null)
    {
        parent::__construct(422, $message, $previous);
    }
}
