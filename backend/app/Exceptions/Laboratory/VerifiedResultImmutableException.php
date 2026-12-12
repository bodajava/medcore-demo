<?php

declare(strict_types=1);

namespace App\Exceptions\Laboratory;

use Symfony\Component\HttpKernel\Exception\HttpException;

class VerifiedResultImmutableException extends HttpException
{
    public function __construct(string $message = 'Verified lab results are immutable; use the amendment workflow instead.', ?\Throwable $previous = null)
    {
        parent::__construct(409, $message, $previous);
    }
}
