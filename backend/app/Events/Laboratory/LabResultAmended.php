<?php

declare(strict_types=1);

namespace App\Events\Laboratory;

use App\Models\LabResult;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

class LabResultAmended
{
    use Dispatchable;

    public function __construct(
        public readonly LabResult $original,
        public readonly LabResult $amended,
        public readonly User $user,
    ) {}
}
