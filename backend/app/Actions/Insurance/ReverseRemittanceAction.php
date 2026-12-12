<?php

declare(strict_types=1);

namespace App\Actions\Insurance;

use App\Actions\Billing\RefundPaymentAction;
use App\Enums\InsuranceClaimStatus;
use App\Enums\RemittanceStatus;
use App\Exceptions\Insurance\InvalidRemittanceTransitionException;
use App\Models\InsuranceRemittance;
use App\Models\Payment;
use App\Models\User;
use App\Services\Audit\AuditService;
use Illuminate\Support\Facades\DB;

class ReverseRemittanceAction
{
    public function __construct(
        private readonly RefundPaymentAction $refundPayment,
        private readonly AuditService $audit,
    ) {}

    public function execute(InsuranceRemittance $remittance, User $user): InsuranceRemittance
    {
        return DB::transaction(function () use ($remittance, $user): InsuranceRemittance {
            /** @var InsuranceRemittance $locked */
            $locked = InsuranceRemittance::query()->whereKey($remittance->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [RemittanceStatus::Applied, RemittanceStatus::PartiallyApplied], true)) {
                throw new InvalidRemittanceTransitionException('Only applied remittances can be reversed.');
            }

            $claims = [];

            foreach ($locked->lines as $line) {
                $claim = $line->claim;
                $claims[$claim->id] = $claim;

                $newPaid = max(0.0, round((float) $claim->total_paid - (float) $line->paid_amount, 2));

                $status = match (true) {
                    $newPaid >= (float) $claim->total_approved - 0.009 => InsuranceClaimStatus::Paid,
                    $newPaid > 0 => InsuranceClaimStatus::PartiallyPaid,
                    (float) $claim->total_denied > 0.009 => InsuranceClaimStatus::PartiallyAccepted,
                    default => InsuranceClaimStatus::Accepted,
                };

                $claim->update([
                    'total_paid' => (string) $newPaid,
                    'status' => $status,
                    'updated_by' => $user->id,
                ]);
            }

            foreach (array_values($claims) as $claim) {
                $payments = Payment::query()
                    ->where('company_id', $locked->company_id)
                    ->where('invoice_id', $claim->invoice_id)
                    ->where('reference', 'REM:'.$locked->remittance_number)
                    ->get();

                foreach ($payments as $payment) {
                    $this->refundPayment->execute($payment, $user, 'Reversed remittance '.$locked->remittance_number);
                }
            }

            $locked->update([
                'unapplied_amount' => (string) $locked->total_amount,
                'status' => RemittanceStatus::Reversed,
            ]);

            $this->audit->record(
                $user,
                'remittance.reversed',
                'insurance_remittance',
                $locked->id,
                $locked->uuid,
                ['remittance_number' => $locked->remittance_number],
            );

            return $locked->fresh();
        });
    }
}
