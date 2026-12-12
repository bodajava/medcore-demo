<?php

declare(strict_types=1);

namespace App\Events\EMR;

use App\Models\Encounter;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

class EncounterCancelled
{
    use Dispatchable;

    public function __construct(
        public readonly Encounter $encounter,
        public readonly User $user,
        public readonly string $reason,
    ) {}
}
