<?php

declare(strict_types=1);

namespace App\Events\Pharmacy;

use App\Models\Dispensing;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

class MedicationDispensed
{
    use Dispatchable;

    public function __construct(
        public readonly Dispensing $dispensing,
        public readonly User $user,
        public readonly bool $controlled,
    ) {}
}
