<?php

declare(strict_types=1);

namespace App\Exceptions\Inventory;

use Symfony\Component\HttpKernel\Exception\HttpException;

class WarehouseAccessDeniedException extends HttpException
{
    public function __construct(string $message = 'The active branch is not allowed to access this warehouse.', ?\Throwable $previous = null)
    {
        parent::__construct(403, $message, $previous);
    }
}
