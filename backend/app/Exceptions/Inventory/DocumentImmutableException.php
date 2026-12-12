<?php

declare(strict_types=1);

namespace App\Exceptions\Inventory;

use Symfony\Component\HttpKernel\Exception\HttpException;

class DocumentImmutableException extends HttpException
{
    public function __construct(string $message = 'This document has been finalized and cannot be modified.', ?\Throwable $previous = null)
    {
        parent::__construct(409, $message, $previous);
    }
}
