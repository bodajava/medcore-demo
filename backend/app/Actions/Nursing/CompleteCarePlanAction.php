<?php

declare(strict_types=1);

namespace App\Actions\Nursing;

use App\Models\CarePlan;
use App\Models\User;

class CompleteCarePlanAction
{
    public function execute(
        CarePlan $plan,
        User $actor,
        int $companyId
    ): CarePlan {
        if ($plan->company_id !== $companyId) {
            throw new \InvalidArgumentException('Care plan belongs to another tenant.');
        }

        if ($plan->status === 'completed') {
            return $plan;
        }

        $plan->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        return $plan;
    }
}
