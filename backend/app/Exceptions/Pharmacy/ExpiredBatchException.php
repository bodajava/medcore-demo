<?php

declare(strict_types=1);

namespace App\Exceptions\Pharmacy;

use Symfony\Component\HttpKernel\Exception\HttpException;

class ExpiredBatchException extends HttpException
{
    public function __construct(string $message = 'Stock from an expired batch cannot be dispensed.', ?\Throwable $previous = null)
    {
        parent::__construct(422, $message, $previous);
    }
}
