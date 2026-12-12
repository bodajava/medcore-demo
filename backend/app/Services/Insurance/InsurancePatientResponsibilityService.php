<?php

declare(strict_types=1);

namespace App\Services\Insurance;

use App\Models\InsuranceClaim;
use App\Models\InsurancePlan;
use Illuminate\Support\Facades\DB;

/**
 * Computes the patient's financial responsibility for a claim.
 *
 * Responsibility = denied items + co-insurance on approved services
 * (uncovered percentage) + copay + deductible contribution, capped at the
 * claimed amount and never negative.
 */
final class InsurancePatientResponsibilityService
{
    public function forClaim(InsuranceClaim $claim, float $approvedAmount, float $deniedAmount): float
    {
        $claimed = round((float) $claim->total_claimed, 2);
        $plan = $claim->plan;

        $approvedAmount = max(0.0, round($approvedAmount, 2));
        $deniedAmount = max(0.0, round($deniedAmount, 2));

        $coveragePercentage = $plan instanceof InsurancePlan ? (float) $plan->coverage_percentage : 100.0;
        $uncoveredPercentage = max(0.0, 100.0 - $coveragePercentage) / 100.0;

        $coinsurance = round($approvedAmount * $uncoveredPercentage, 2);

        $copay = 0.0;
        $deductible = 0.0;

        if ($plan instanceof InsurancePlan) {
            $approvedRemainder = max(0.0, round($approvedAmount - $coinsurance, 2));

            $copay = min(
                max(0.0, (float) $plan->copay_amount),
                $approvedRemainder,
            );

            $deductibleRemainder = max(0.0, round($approvedRemainder - $copay, 2));
            $accumulatedDeductible = $this->accumulatedDeductibleUsage($claim, $plan);
            $remainingDeductible = max(0.0, round((float) $plan->deductible_amount - $accumulatedDeductible, 2));
            $deductible = min($remainingDeductible, $deductibleRemainder);
        }

        $responsibility = round($deniedAmount + $coinsurance + $copay + $deductible, 2);

        return max(0.0, min($responsibility, $claimed));
    }

    public function deductibleRemainingForPolicy(int $policyId, InsurancePlan $plan, int $year): float
    {
        $used = (float) DB::table('insurance_claims')
            ->where('patient_policy_id', $policyId)
            ->whereNotNull('adjudicated_at')
            ->whereBetween('adjudicated_at', ["{$year}-01-01 00:00:00", "{$year}-12-31 23:59:59"])
            ->sum('patient_responsibility');

        return max(0.0, round((float) $plan->deductible_amount - $used, 2));
    }

    public function annualClaimedForPolicy(int $policyId, int $year): float
    {
        return (float) DB::table('insurance_claims')
            ->where('patient_policy_id', $policyId)
            ->whereNotNull('adjudicated_at')
            ->whereBetween('adjudicated_at', ["{$year}-01-01 00:00:00", "{$year}-12-31 23:59:59"])
            ->sum('total_approved');
    }

    private function accumulatedDeductibleUsage(InsuranceClaim $claim, InsurancePlan $plan): float
    {
        $year = (int) now()->year;

        $used = (float) DB::table('insurance_claims')
            ->where('patient_policy_id', $claim->patient_policy_id)
            ->where('id', '!=', $claim->id)
            ->whereNotNull('adjudicated_at')
            ->whereBetween('adjudicated_at', ["{$year}-01-01 00:00:00", "{$year}-12-31 23:59:59"])
            ->sum('patient_responsibility');

        return min((float) $plan->deductible_amount, $used);
    }
}
