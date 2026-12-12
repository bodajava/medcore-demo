<?php

declare(strict_types=1);

namespace App\Exceptions\Inventory;

use Symfony\Component\HttpKernel\Exception\HttpException;

class NonPositiveQuantityException extends HttpException
{
    public function __construct(string $message = 'Quantity must be greater than zero.', ?\Throwable $previous = null)
    {
        parent::__construct(422, $message, $previous);
    }
}
