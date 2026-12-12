<?php

declare(strict_types=1);

namespace App\Exceptions\Inventory;

use Symfony\Component\HttpKernel\Exception\HttpException;

class StockCountVarianceRequiresApprovalException extends HttpException
{
    public function __construct(string $message = 'Stock count variances require approval before posting.', ?\Throwable $previous = null)
    {
        parent::__construct(409, $message, $previous);
    }
}
