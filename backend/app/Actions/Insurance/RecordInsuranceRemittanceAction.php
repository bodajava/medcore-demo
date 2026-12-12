<?php

declare(strict_types=1);

namespace App\Actions\Insurance;

use App\Enums\RemittanceStatus;
use App\Models\Company;
use App\Models\InsurancePayer;
use App\Models\InsuranceRemittance;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\DocumentNumberService;
use Illuminate\Support\Str;

class RecordInsuranceRemittanceAction
{
    public function __construct(
        private readonly DocumentNumberService $numbers,
        private readonly AuditService $audit,
    ) {}

    public function execute(
        Company $company,
        ?int $branchId,
        InsurancePayer $payer,
        array $data,
        User $user,
    ): InsuranceRemittance {
        $remittance = InsuranceRemittance::query()->create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $company->id,
            'branch_id' => $branchId,
            'payer_id' => $payer->id,
            'remittance_number' => $this->numbers->generate('REM', 'insurance_remittances'),
            'received_at' => $data['received_at'] ?? now(),
            'total_amount' => $data['total_amount'],
            'unapplied_amount' => $data['total_amount'],
            'status' => RemittanceStatus::Received,
            'reference' => $data['reference'] ?? null,
            'recorded_by' => $user->id,
        ]);

        $this->audit->record(
            $user,
            'remittance.created',
            'insurance_remittance',
            $remittance->id,
            $remittance->uuid,
            [
                'remittance_number' => $remittance->remittance_number,
                'payer_code' => $payer->code,
                'total_amount' => $remittance->total_amount,
            ],
        );

        return $remittance->fresh();
    }
}
