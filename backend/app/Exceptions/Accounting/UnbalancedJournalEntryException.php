<?php

declare(strict_types=1);

namespace App\Exceptions\Accounting;

use Symfony\Component\HttpKernel\Exception\HttpException;

class UnbalancedJournalEntryException extends HttpException
{
    public function __construct(string $message = 'Journal entry must be balanced (debits must equal credits).', ?\Throwable $previous = null)
    {
        parent::__construct(422, $message, $previous);
    }
}
