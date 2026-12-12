<?php

declare(strict_types=1);

namespace App\Exceptions\Billing;

use Symfony\Component\HttpKernel\Exception\HttpException;

class OverpaymentException extends HttpException
{
    public function __construct(string $message = 'Payment amount exceeds the invoice balance.', ?\Throwable $previous = null)
    {
        parent::__construct(422, $message, $previous);
    }
}
