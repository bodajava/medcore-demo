<?php

declare(strict_types=1);

namespace App\Events\Pharmacy;

use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

class StockAdjusted
{
    use Dispatchable;

    public function __construct(
        public readonly StockMovement $movement,
        public readonly User $user,
    ) {}
}
