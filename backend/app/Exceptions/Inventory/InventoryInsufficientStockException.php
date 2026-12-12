<?php

declare(strict_types=1);

namespace App\Exceptions\Inventory;

use Symfony\Component\HttpKernel\Exception\HttpException;

class InventoryInsufficientStockException extends HttpException
{
    public function __construct(string $message = 'Insufficient inventory available.', ?\Throwable $previous = null)
    {
        parent::__construct(409, $message, $previous);
    }
}
