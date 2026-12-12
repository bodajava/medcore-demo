<?php

declare(strict_types=1);

namespace App\Actions\Insurance;

use App\Enums\InsuranceClaimLineStatus;
use App\Enums\InsuranceClaimStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PatientInsurancePolicyStatus;
use App\Exceptions\Billing\InvalidInvoiceTransitionException;
use App\Exceptions\Insurance\CrossTenantInsuranceReferenceException;
use App\Exceptions\Insurance\DuplicateActiveClaimException;
use App\Exceptions\Insurance\PolicyNotActiveException;
use App\Exceptions\Insurance\PreAuthorizationUnavailableException;
use App\Models\Encounter;
use App\Models\InsuranceClaim;
use App\Models\InsuranceClaimLine;
use App\Models\InsurancePreAuthorization;
use App\Models\Invoice;
use App\Models\PatientInsurancePolicy;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\DocumentNumberService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateClaimFromInvoiceAction
{
    public function __construct(
        private readonly DocumentNumberService $numbers,
        private readonly AuditService $audit,
    ) {}

    public function execute(Invoice $invoice, array $data, ?User $user = null): InsuranceClaim
    {
        if (in_array($invoice->status, [InvoiceStatus::Draft, InvoiceStatus::Cancelled], true)) {
            throw new InvalidInvoiceTransitionException('Insurance claims require an issued invoice.');
        }

        $policy = $this->resolveActivePolicy($invoice);

        $encounter = $this->resolveEncounter($invoice, $data['encounter_uuid'] ?? null);
        $preAuthorization = $this->resolvePreAuthorization($invoice, $policy, $data['pre_authorization_uuid'] ?? null);

        $claimType = $data['claim_type'] ?? 'professional';

        return DB::transaction(function () use ($invoice, $policy, $encounter, $preAuthorization, $claimType, $user): InsuranceClaim {
            $existing = InsuranceClaim::query()
                ->where('invoice_id', $invoice->id)
                ->where('company_id', $invoice->company_id)
                ->whereNotIn('status', [InsuranceClaimStatus::Cancelled->value])
                ->exists();

            if ($existing) {
                throw new DuplicateActiveClaimException;
            }

            $claim = InsuranceClaim::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $invoice->company_id,
                'branch_id' => $invoice->branch_id,
                'patient_id' => $invoice->patient_id,
                'invoice_id' => $invoice->id,
                'payer_id' => $policy->plan->insurance_payer_id,
                'plan_id' => $policy->insurance_plan_id,
                'patient_policy_id' => $policy->id,
                'encounter_id' => $encounter?->id,
                'pre_authorization_id' => $preAuthorization?->id,
                'claim_number' => $this->numbers->generate('CLM', 'insurance_claims'),
                'claim_type' => $claimType,
                'provider' => $policy->plan->payer->name,
                'status' => InsuranceClaimStatus::Draft,
                'version' => 1,
                'submitted_amount' => '0.00',
            ]);

            $totalClaimed = $this->createLinesFromInvoice($claim, $invoice);

            $claim->update([
                'submitted_amount' => (string) $totalClaimed,
                'total_claimed' => (string) $totalClaimed,
            ]);

            $this->audit->record(
                $user,
                'claim.created',
                'insurance_claim',
                $claim->id,
                $claim->uuid,
                [
                    'claim_number' => $claim->claim_number,
                    'invoice_number' => $invoice->invoice_number,
                    'patient_uuid' => $invoice->patient?->uuid,
                    'total_claimed' => $totalClaimed,
                ],
            );

            return $claim->fresh();
        });
    }

    private function createLinesFromInvoice(InsuranceClaim $claim, Invoice $invoice): float
    {
        $total = 0.0;

        foreach ($invoice->items as $item) {
            $lineTotal = round((float) $item->line_total, 2);
            $total += $lineTotal;

            InsuranceClaimLine::query()->create([
                'uuid' => (string) Str::uuid(),
                'insurance_claim_id' => $claim->id,
                'invoice_item_id' => $item->id,
                'service_code' => $item->code ?? $item->item_type->value,
                'description' => $item->description,
                'quantity' => (string) $item->quantity,
                'unit_price' => (string) $item->unit_price,
                'claimed_amount' => (string) $lineTotal,
                'status' => InsuranceClaimLineStatus::Pending,
            ]);
        }

        return round($total, 2);
    }

    private function resolveActivePolicy(Invoice $invoice): PatientInsurancePolicy
    {
        $policy = PatientInsurancePolicy::query()
            ->with(['plan.payer'])
            ->where('company_id', $invoice->company_id)
            ->where('patient_id', $invoice->patient_id)
            ->where('status', PatientInsurancePolicyStatus::Active->value)
            ->whereDate('effective_from', '<=', $invoice->issue_date->toDateString())
            ->where(function ($query) use ($invoice) {
                $query->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $invoice->issue_date->toDateString());
            })
            ->orderByDesc('is_primary')
            ->orderByDesc('effective_from')
            ->first();

        if ($policy === null) {
            throw new PolicyNotActiveException('The patient must have an active insurance policy to create a claim.');
        }

        return $policy;
    }

    private function resolveEncounter(Invoice $invoice, ?string $encounterUuid): ?Encounter
    {
        if ($encounterUuid === null) {
            return null;
        }

        $encounter = Encounter::query()
            ->where('uuid', $encounterUuid)
            ->where('company_id', $invoice->company_id)
            ->where('patient_id', $invoice->patient_id)
            ->first();

        if ($encounter === null) {
            throw new CrossTenantInsuranceReferenceException('Encounter must belong to the same company and patient as the invoice.');
        }

        return $encounter;
    }

    private function resolvePreAuthorization(Invoice $invoice, PatientInsurancePolicy $policy, ?string $preAuthorizationUuid): ?InsurancePreAuthorization
    {
        $requires = (bool) $policy->plan->requires_pre_authorization;

        if ($preAuthorizationUuid !== null) {
            $preAuthorization = InsurancePreAuthorization::query()
                ->where('uuid', $preAuthorizationUuid)
                ->where('company_id', $invoice->company_id)
                ->where('patient_id', $invoice->patient_id)
                ->where('patient_insurance_policy_id', $policy->id)
                ->first();

            if ($preAuthorization === null || ! $preAuthorization->isCurrentlyValid()) {
                throw new PreAuthorizationUnavailableException('The referenced pre-authorization is not valid for this claim.');
            }

            return $preAuthorization;
        }

        if ($requires) {
            throw new PreAuthorizationUnavailableException('This plan requires a pre-authorization before a claim can be created.');
        }

        return null;
    }
}
