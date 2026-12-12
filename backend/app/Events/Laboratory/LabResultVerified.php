<?php

declare(strict_types=1);

namespace App\Events\Laboratory;

use App\Models\LabResult;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

class LabResultVerified
{
    use Dispatchable;

    public function __construct(
        public readonly LabResult $labResult,
        public readonly User $user,
        public readonly bool $critical,
    ) {}
}
