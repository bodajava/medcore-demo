<?php

declare(strict_types=1);

namespace App\Events\EMR;

use App\Models\PatientAllergy;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

class PatientAllergyChanged
{
    use Dispatchable;

    public function __construct(
        public readonly PatientAllergy $allergy,
        public readonly User $user,
        public readonly string $action,
    ) {}
}
