<?php

declare(strict_types=1);

namespace App\Exceptions\Inventory;

use Symfony\Component\HttpKernel\Exception\HttpException;

class ExpiredLotException extends HttpException
{
    public function __construct(string $message = 'The selected lot has expired and cannot be used.', ?\Throwable $previous = null)
    {
        parent::__construct(409, $message, $previous);
    }
}
