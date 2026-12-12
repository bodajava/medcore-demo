<?php

declare(strict_types=1);

namespace App\Exceptions\Procurement;

use Symfony\Component\HttpKernel\Exception\HttpException;

class AccountingConfigurationRequiredException extends HttpException
{
    public function __construct(string $message = 'Inventory accounting accounts are not configured for this company.', ?\Throwable $previous = null)
    {
        parent::__construct(409, $message, $previous);
    }
}
