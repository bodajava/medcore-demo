<?php

declare(strict_types=1);

namespace App\Exceptions\Procurement;

use Symfony\Component\HttpKernel\Exception\HttpException;

class InvalidRequisitionTransitionException extends HttpException
{
    public function __construct(string $message = 'The requisition state does not allow this operation.', ?\Throwable $previous = null)
    {
        parent::__construct(409, $message, $previous);
    }
}
