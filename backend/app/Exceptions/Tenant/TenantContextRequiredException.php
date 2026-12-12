<?php

declare(strict_types=1);

namespace App\Exceptions\Tenant;

use Symfony\Component\HttpKernel\Exception\HttpException;

class TenantContextRequiredException extends HttpException
{
    public function __construct(string $message = 'Tenant context is required.', ?\Throwable $previous = null)
    {
        parent::__construct(409, $message, $previous, [], 0);
    }
}
