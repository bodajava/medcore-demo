<?php

declare(strict_types=1);

namespace App\Actions\Insurance;

use App\Actions\Billing\RecordPaymentAction;
use App\Enums\InsuranceClaimLineStatus;
use App\Enums\InsuranceClaimStatus;
use App\Enums\RemittanceStatus;
use App\Exceptions\Insurance\CrossTenantInsuranceReferenceException;
use App\Exceptions\Insurance\InvalidRemittanceTransitionException;
use App\Exceptions\Insurance\RemittanceAlreadyAppliedException;
use App\Exceptions\Insurance\RemittanceOverapplicationException;
use App\Models\InsuranceClaim;
use App\Models\InsuranceRemittance;
use App\Models\InsuranceRemittanceLine;
use App\Models\Invoice;
use App\Models\User;
use App\Services\Accounting\AccountingPeriodGuard;
use App\Services\Audit\AuditService;
use App\Services\Insurance\InsuranceClaimStateMachine;
use Illuminate\Support\Facades\DB;

class ApplyRemittanceAction
{
    public function __construct(
        private readonly RecordPaymentAction $recordPayment,
        private readonly AccountingPeriodGuard $periodGuard,
        private readonly InsuranceClaimStateMachine $machine,
        private readonly AuditService $audit,
    ) {}

    public function execute(InsuranceRemittance $remittance, array $lines, User $user): InsuranceRemittance
    {
        return DB::transaction(function () use ($remittance, $lines, $user): InsuranceRemittance {
            /** @var InsuranceRemittance $locked */
            $locked = InsuranceRemittance::query()->whereKey($remittance->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [RemittanceStatus::Received, RemittanceStatus::PartiallyApplied], true)) {
                throw new InvalidRemittanceTransitionException('Only received or partially applied remittances can be applied.');
            }

            $this->periodGuard->assertDatePostable(
                $locked->company,
                $locked->received_at->toDateString(),
            );

            $resolved = $this->resolveLines($locked, $lines);

            $appliedTotal = 0.0;

            foreach ($resolved as $entry) {
                $claim = $entry['claim'];
                $paid = $entry['paid_amount'];

                $this->machine->assert($claim->status, $this->targetClaimStatus($claim, $paid));

                $newPaid = round((float) $claim->total_paid + $paid, 2);

                $claim->update([
                    'total_paid' => (string) $newPaid,
                    'status' => $newPaid >= (float) $claim->total_approved - 0.009
                        ? InsuranceClaimStatus::Paid
                        : InsuranceClaimStatus::PartiallyPaid,
                    'updated_by' => $user->id,
                ]);

                if ($newPaid >= (float) $claim->total_approved - 0.009) {
                    $claim->lines()
                        ->where('approved_amount', '>', 0)
                        ->update(['status' => InsuranceClaimLineStatus::Paid->value]);
                }

                $appliedTotal += $paid;
            }

            $payments = $this->recordPayments($resolved, $locked->remittance_number, $user);

            $newUnapplied = round((float) $locked->unapplied_amount - $appliedTotal, 2);
            if ($newUnapplied < -0.009) {
                throw new RemittanceOverapplicationException('Applied payments exceed the remittance total.');
            }

            $locked->update([
                'unapplied_amount' => (string) max(0.0, $newUnapplied),
                'status' => $newUnapplied <= 0.009
                    ? RemittanceStatus::Applied
                    : RemittanceStatus::PartiallyApplied,
            ]);

            $this->audit->record(
                $user,
                'remittance.applied',
                'insurance_remittance',
                $locked->id,
                $locked->uuid,
                [
                    'remittance_number' => $locked->remittance_number,
                    'applied_amount' => round($appliedTotal, 2),
                    'payments_recorded' => count($payments),
                ],
            );

            return $locked->fresh(['lines', 'payer']);
        });
    }

    /**
     * Resolve and validate every application line before any write happens.
     * Guards: claim belongs to the company, was adjudicated, not already
     * applied within this remittance, and paid does not exceed approved.
     */
    private function resolveLines(InsuranceRemittance $remittance, array $lines): array
    {
        $existingClaims = $remittance->lines()->pluck('insurance_claim_id')->all();
        $seenClaims = [];

        $resolved = [];

        foreach ($lines as $line) {
            $claim = InsuranceClaim::query()
                ->where('uuid', $line['claim_uuid'])
                ->where('company_id', $remittance->company_id)
                ->first();

            if ($claim === null) {
                throw new CrossTenantInsuranceReferenceException('Claim must belong to the same company as the remittance.');
            }

            if (in_array($claim->id, $existingClaims, true) || in_array($claim->id, $seenClaims, true)) {
                throw new RemittanceAlreadyAppliedException('This claim has already been applied within the remittance.');
            }
            $seenClaims[] = $claim->id;

            if (! in_array($claim->status, [
                InsuranceClaimStatus::Accepted,
                InsuranceClaimStatus::PartiallyAccepted,
                InsuranceClaimStatus::PartiallyPaid,
                InsuranceClaimStatus::Paid,
            ], true)) {
                throw new InvalidRemittanceTransitionException('Only adjudicated claims can receive remittance payments.');
            }

            $paid = round((float) $line['paid_amount'], 2);
            $adjustment = round((float) ($line['adjustment_amount'] ?? 0), 2);
            $responsibility = round((float) ($line['patient_responsibility'] ?? 0), 2);

            if ($paid + $adjustment + $responsibility > (float) $claim->total_approved + 0.009) {
                throw new RemittanceOverapplicationException('Remittance amounts exceed the approved claim amount.');
            }

            $alreadyPaid = (float) DB::table('insurance_remittance_lines')
                ->where('insurance_claim_id', $claim->id)
                ->sum('paid_amount');

            if ($alreadyPaid + $paid > (float) $claim->total_approved + 0.009) {
                throw new RemittanceOverapplicationException('Total payments exceed the approved claim amount.');
            }

            InsuranceRemittanceLine::query()->create([
                'remittance_id' => $remittance->id,
                'insurance_claim_id' => $claim->id,
                'insurance_claim_line_id' => ! empty($line['claim_line_uuid'])
                    ? $claim->lines()->where('uuid', $line['claim_line_uuid'])->value('id')
                    : null,
                'paid_amount' => (string) $paid,
                'adjustment_amount' => (string) $adjustment,
                'patient_responsibility' => (string) $responsibility,
                'adjustment_code' => $line['adjustment_code'] ?? null,
                'adjustment_reason' => $line['adjustment_reason'] ?? null,
            ]);

            $resolved[] = [
                'claim' => $claim,
                'paid_amount' => $paid,
            ];
        }

        return $resolved;
    }

    private function targetClaimStatus(InsuranceClaim $claim, float $paid): InsuranceClaimStatus
    {
        $wouldBePaid = (float) $claim->total_paid + $paid >= (float) $claim->total_approved - 0.009;

        if ($claim->status === InsuranceClaimStatus::PartiallyPaid) {
            return $wouldBePaid ? InsuranceClaimStatus::Paid : InsuranceClaimStatus::PartiallyPaid;
        }

        return $wouldBePaid ? InsuranceClaimStatus::Paid : InsuranceClaimStatus::PartiallyPaid;
    }

    /**
     * Record one insurance payment per invoice touched by the application,
     * reusing the existing Payment/Accounting pipeline (PaymentCompleted ->
     * journal auto-post). Payments are tagged with the remittance reference
     * so a reversal can refund them.
     */
    private function recordPayments(array $resolved, string $remittanceNumber, User $user): array
    {
        $byInvoice = [];

        foreach ($resolved as $entry) {
            $claim = $entry['claim'];
            $invoiceId = $claim->invoice_id;
            $byInvoice[$invoiceId] = ($byInvoice[$invoiceId] ?? 0.0) + $entry['paid_amount'];
        }

        $payments = [];

        foreach ($byInvoice as $invoiceId => $amount) {
            $invoice = Invoice::query()->whereKey($invoiceId)->first();
            $amount = round($amount, 2);

            if ($invoice === null || $amount <= 0) {
                continue;
            }

            $payments[] = $this->recordPayment->execute(
                $invoice,
                'insurance',
                $amount,
                $user,
                now()->toDateTimeString(),
                'REM:'.$remittanceNumber,
                null,
            );
        }

        return $payments;
    }
}
