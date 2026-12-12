<?php

declare(strict_types=1);

namespace App\Exceptions\Inventory;

use Symfony\Component\HttpKernel\Exception\HttpException;

class NegativeStockException extends HttpException
{
    public function __construct(string $message = 'The operation would create negative stock, which is not allowed for this warehouse.', ?\Throwable $previous = null)
    {
        parent::__construct(409, $message, $previous);
    }
}
