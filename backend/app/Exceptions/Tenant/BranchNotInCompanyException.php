<?php

declare(strict_types=1);

namespace App\Exceptions\Tenant;

use Symfony\Component\HttpKernel\Exception\HttpException;

class BranchNotInCompanyException extends HttpException
{
    public function __construct(string $message = 'The specified branch does not belong to the active company.', ?\Throwable $previous = null)
    {
        parent::__construct(422, $message, $previous, [], 0);
    }
}
