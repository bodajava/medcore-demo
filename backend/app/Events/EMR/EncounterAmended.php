<?php

declare(strict_types=1);

namespace App\Events\EMR;

use App\Models\Encounter;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

class EncounterAmended
{
    use Dispatchable;

    public function __construct(
        public readonly Encounter $amended,
        public readonly Encounter $previous,
        public readonly User $user,
    ) {}
}
