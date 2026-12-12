<?php

declare(strict_types=1);

namespace App\Exceptions\Procurement;

use Symfony\Component\HttpKernel\Exception\HttpException;

class SupplierInvoiceMatchFailedException extends HttpException
{
    /**
     * @param  array<string, mixed>  $violations
     */
    public function __construct(
        string $message = 'The supplier invoice could not be matched against the purchase order and goods receipt.',
        public readonly array $violations = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct(422, $message, $previous);
    }
}
