<?php

declare(strict_types=1);

namespace App\Exceptions\Inventory;

use Symfony\Component\HttpKernel\Exception\HttpException;

class SerialNumberRequiredException extends HttpException
{
    public function __construct(string $message = 'A serial number is required for this item.', ?\Throwable $previous = null)
    {
        parent::__construct(422, $message, $previous);
    }
}
