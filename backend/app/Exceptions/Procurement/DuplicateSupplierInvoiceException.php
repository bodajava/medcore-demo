<?php

declare(strict_types=1);

namespace App\Exceptions\Procurement;

use Symfony\Component\HttpKernel\Exception\HttpException;

class DuplicateSupplierInvoiceException extends HttpException
{
    public function __construct(string $message = 'A supplier invoice with this number already exists for this supplier.', ?\Throwable $previous = null)
    {
        parent::__construct(409, $message, $previous);
    }
}
