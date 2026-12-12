<?php

declare(strict_types=1);

namespace App\Exceptions\Laboratory;

use Symfony\Component\HttpKernel\Exception\HttpException;

class InvalidLabTransitionException extends HttpException
{
    public function __construct(string $message = 'Invalid laboratory order state transition.', ?\Throwable $previous = null)
    {
        parent::__construct(409, $message, $previous);
    }
}
