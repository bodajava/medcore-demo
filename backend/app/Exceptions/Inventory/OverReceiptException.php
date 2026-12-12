<?php

declare(strict_types=1);

namespace App\Exceptions\Inventory;

use Symfony\Component\HttpKernel\Exception\HttpException;

class OverReceiptException extends HttpException
{
    public function __construct(string $message = 'Received quantity exceeds the ordered quantity.', ?\Throwable $previous = null)
    {
        parent::__construct(422, $message, $previous);
    }
}
