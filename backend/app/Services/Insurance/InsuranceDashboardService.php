<?php

declare(strict_types=1);

namespace App\Services\Insurance;

use App\Enums\InsuranceClaimStatus;
use App\Models\InsuranceClaim;

/**
 * Tenant-scoped insurance dashboard aggregates.
 */
final class InsuranceDashboardService
{
    private const OUTSTANDING_STATUSES = [
        InsuranceClaimStatus::Draft->value,
        InsuranceClaimStatus::Ready->value,
        InsuranceClaimStatus::Submitted->value,
        InsuranceClaimStatus::Acknowledged->value,
        InsuranceClaimStatus::UnderReview->value,
        InsuranceClaimStatus::Accepted->value,
        InsuranceClaimStatus::PartiallyAccepted->value,
        InsuranceClaimStatus::ResubmissionRequired->value,
        InsuranceClaimStatus::Resubmitted->value,
        InsuranceClaimStatus::PartiallyPaid->value,
    ];

    public function forCompany(int $companyId): array
    {
        $claims = InsuranceClaim::query()
            ->where('company_id', $companyId)
            ->whereIn('status', self::OUTSTANDING_STATUSES)
            ->get(['id', 'status', 'total_claimed', 'total_approved', 'total_denied', 'total_paid', 'submitted_at', 'adjudicated_at']);

        $submitted = $claims->filter(fn (InsuranceClaim $c) => $c->submitted_at !== null);
        $adjudicated = $claims->filter(fn (InsuranceClaim $c) => $c->adjudicated_at !== null);

        $submittedAmount = $submitted->sum(fn (InsuranceClaim $c) => (float) $c->total_claimed);
        $acceptedAmount = $adjudicated->sum(fn (InsuranceClaim $c) => (float) $c->total_approved);
        $deniedAmount = $adjudicated->sum(fn (InsuranceClaim $c) => (float) $c->total_denied);
        $paidAmount = $claims->sum(fn (InsuranceClaim $c) => (float) $c->total_paid);

        $denialRate = $submittedAmount > 0
            ? round($deniedAmount / $submittedAmount * 100, 2)
            : 0.0;

        $daysToAdjudication = $adjudicated
            ->filter(fn (InsuranceClaim $c) => $c->submitted_at !== null)
            ->map(fn (InsuranceClaim $c) => (float) $c->submitted_at->diffInDays($c->adjudicated_at))
            ->values();

        $averageDays = $daysToAdjudication->isNotEmpty()
            ? round($daysToAdjudication->average(), 2)
            : 0.0;

        $aging = [
            'days_0_30' => $submitted->filter(fn (InsuranceClaim $c) => $c->submitted_at->diffInDays(now()) <= 30)->count(),
            'days_31_60' => $submitted->filter(fn (InsuranceClaim $c) => $c->submitted_at->diffInDays(now()) > 30 && $c->submitted_at->diffInDays(now()) <= 60)->count(),
            'days_61_90' => $submitted->filter(fn (InsuranceClaim $c) => $c->submitted_at->diffInDays(now()) > 60 && $c->submitted_at->diffInDays(now()) <= 90)->count(),
            'days_90_plus' => $submitted->filter(fn (InsuranceClaim $c) => $c->submitted_at->diffInDays(now()) > 90)->count(),
        ];

        return [
            'outstanding_claims' => $claims->count(),
            'submitted_amount' => round($submittedAmount, 2),
            'accepted_amount' => round($acceptedAmount, 2),
            'denied_amount' => round($deniedAmount, 2),
            'paid_amount' => round($paidAmount, 2),
            'denial_rate' => $denialRate,
            'average_days_to_adjudication' => $averageDays,
            'aging' => $aging,
        ];
    }
}
