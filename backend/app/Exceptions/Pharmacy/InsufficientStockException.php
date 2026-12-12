<?php

declare(strict_types=1);

namespace App\Exceptions\Pharmacy;

use Symfony\Component\HttpKernel\Exception\HttpException;

class InsufficientStockException extends HttpException
{
    public function __construct(string $message = 'Insufficient stock available.', ?\Throwable $previous = null)
    {
        parent::__construct(422, $message, $previous);
    }
}
