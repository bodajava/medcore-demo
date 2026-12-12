<?php

declare(strict_types=1);

namespace App\Exceptions\Telemedicine;

use Symfony\Component\HttpKernel\Exception\HttpException;

class InvalidAppointmentTypeException extends HttpException
{
    public function __construct(string $message = 'A telemedicine consultation can only be started for a telemedicine appointment.', ?\Throwable $previous = null)
    {
        parent::__construct(422, $message, $previous);
    }
}
