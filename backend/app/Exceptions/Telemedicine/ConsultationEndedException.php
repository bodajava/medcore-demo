<?php

declare(strict_types=1);

namespace App\Exceptions\Telemedicine;

use Symfony\Component\HttpKernel\Exception\HttpException;

class ConsultationEndedException extends HttpException
{
    public function __construct(string $message = 'This consultation has ended.', ?\Throwable $previous = null)
    {
        parent::__construct(409, $message, $previous);
    }
}
