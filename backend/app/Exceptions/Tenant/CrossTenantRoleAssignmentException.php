<?php

declare(strict_types=1);

namespace App\Exceptions\Tenant;

use Symfony\Component\HttpKernel\Exception\HttpException;

class CrossTenantRoleAssignmentException extends HttpException
{
    public function __construct(string $message = 'Cross-tenant role assignment is not allowed.', ?\Throwable $previous = null)
    {
        parent::__construct(422, $message, $previous, [], 0);
    }
}
