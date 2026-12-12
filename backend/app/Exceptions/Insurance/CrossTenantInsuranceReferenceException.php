<?php

declare(strict_types=1);

namespace App\Exceptions\Insurance;

use Symfony\Component\HttpKernel\Exception\HttpException;

class CrossTenantInsuranceReferenceException extends HttpException
{
    public function __construct(string $message = 'Referenced record belongs to a different company.', ?\Throwable $previous = null)
    {
        parent::__construct(403, $message, $previous);
    }
}
