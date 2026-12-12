<?php

declare(strict_types=1);

namespace App\Exceptions\Inventory;

use Symfony\Component\HttpKernel\Exception\HttpException;

class QuarantinedLotException extends HttpException
{
    public function __construct(string $message = 'The selected lot is quarantined and cannot be used.', ?\Throwable $previous = null)
    {
        parent::__construct(409, $message, $previous);
    }
}
