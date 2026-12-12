<?php

declare(strict_types=1);

namespace App\Exceptions\Telemedicine;

use Symfony\Component\HttpKernel\Exception\HttpException;

class ConsultationNotActiveException extends HttpException
{
    public function __construct(string $message = 'The doctor has not started this consultation yet.', ?\Throwable $previous = null)
    {
        parent::__construct(404, $message, $previous);
    }
}
