<?php

declare(strict_types=1);

namespace App\Exceptions\Insurance;

use Symfony\Component\HttpKernel\Exception\HttpException;

class PolicyNotActiveException extends HttpException
{
    public function __construct(string $message = 'The patient insurance policy is not active.', ?\Throwable $previous = null)
    {
        parent::__construct(422, $message, $previous);
    }
}
