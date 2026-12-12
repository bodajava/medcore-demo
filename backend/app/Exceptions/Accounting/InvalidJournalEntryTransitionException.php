<?php

declare(strict_types=1);

namespace App\Exceptions\Accounting;

use Symfony\Component\HttpKernel\Exception\HttpException;

class InvalidJournalEntryTransitionException extends HttpException
{
    public function __construct(string $message = 'Invalid journal entry state transition.', ?\Throwable $previous = null)
    {
        parent::__construct(409, $message, $previous);
    }
}
