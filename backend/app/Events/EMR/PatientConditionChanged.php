<?php

declare(strict_types=1);

namespace App\Events\EMR;

use App\Models\PatientChronicCondition;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

class PatientConditionChanged
{
    use Dispatchable;

    public function __construct(
        public readonly PatientChronicCondition $condition,
        public readonly User $user,
        public readonly string $action,
    ) {}
}
