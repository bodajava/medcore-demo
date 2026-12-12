<?php

declare(strict_types=1);

namespace App\Exceptions\Clinical;

use Symfony\Component\HttpKernel\Exception\HttpException;

class AppointmentConflictException extends HttpException
{
    public function __construct(string $message = 'Appointment conflict detected.', ?\Throwable $previous = null, private readonly ?array $conflictDetails = null)
    {
        parent::__construct(409, $message, $previous, [], 0);
    }

    public function getConflictDetails(): ?array
    {
        return $this->conflictDetails;
    }
}
