<?php

declare(strict_types=1);

namespace App\Exceptions\Accounting;

use Symfony\Component\HttpKernel\Exception\HttpException;

class PostedJournalEntryImmutableException extends HttpException
{
    public function __construct(string $message = 'Posted journal entries are immutable; use a reversal entry instead.', ?\Throwable $previous = null)
    {
        parent::__construct(409, $message, $previous);
    }
}
