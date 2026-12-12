<?php

declare(strict_types=1);

namespace App\Exceptions\Tenant;

use Symfony\Component\HttpKernel\Exception\HttpException;

class BranchAccessDeniedException extends HttpException
{
    public function __construct(string $message = 'Access denied to this branch.', ?\Throwable $previous = null)
    {
        parent::__construct(403, $message, $previous, [], 0);
    }
}
