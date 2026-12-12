<?php

declare(strict_types=1);

namespace App\Exceptions\Insurance;

use Symfony\Component\HttpKernel\Exception\HttpException;

class EligibilityExpiredException extends HttpException
{
    public function __construct(string $message = 'The eligibility check for this policy has expired.', ?\Throwable $previous = null)
    {
        parent::__construct(409, $message, $previous);
    }
}
