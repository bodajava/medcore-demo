<?php

declare(strict_types=1);

namespace App\Exceptions\Inventory;

use Symfony\Component\HttpKernel\Exception\HttpException;

class CrossCompanyTransferException extends HttpException
{
    public function __construct(string $message = 'Stock cannot be transferred between different companies.', ?\Throwable $previous = null)
    {
        parent::__construct(409, $message, $previous);
    }
}
