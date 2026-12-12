<?php

declare(strict_types=1);

namespace App\Exceptions\Clinical;

use Symfony\Component\HttpKernel\Exception\HttpException;

class InvalidAppointmentTransitionException extends HttpException
{
    public function __construct(string $message = 'Invalid appointment status transition.', ?\Throwable $previous = null)
    {
        parent::__construct(409, $message, $previous, [], 0);
    }
}
