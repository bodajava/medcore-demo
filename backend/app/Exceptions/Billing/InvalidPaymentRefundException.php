<?php

declare(strict_types=1);

namespace App\Exceptions\Billing;

use Symfony\Component\HttpKernel\Exception\HttpException;

class InvalidPaymentRefundException extends HttpException
{
    public function __construct(string $message = 'Only completed payments can be refunded.', ?\Throwable $previous = null)
    {
        parent::__construct(409, $message, $previous);
    }
}
