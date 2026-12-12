<?php

declare(strict_types=1);

namespace App\Actions\Insurance;

use App\Models\Company;
use App\Models\InsurancePayer;
use App\Models\User;
use App\Services\Audit\AuditService;
use Illuminate\Support\Str;

class CreateInsurancePayerAction
{
    public function __construct(private readonly AuditService $audit) {}

    public function execute(Company $company, array $data, User $user): InsurancePayer
    {
        $payer = InsurancePayer::query()->create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $company->id,
            'code' => $data['code'],
            'name' => $data['name'],
            'name_ar' => $data['name_ar'] ?? null,
            'payer_type' => $data['payer_type'],
            'contact_email' => $data['contact_email'] ?? null,
            'contact_phone' => $data['contact_phone'] ?? null,
            'claims_email' => $data['claims_email'] ?? null,
            'electronic_payer_code' => $data['electronic_payer_code'] ?? null,
            'status' => $data['status'],
            'payment_terms_days' => $data['payment_terms_days'] ?? 30,
            'created_by' => $user->id,
        ]);

        $this->audit->record(
            $user,
            'payer.created',
            'insurance_payer',
            $payer->id,
            $payer->uuid,
            [
                'code' => $payer->code,
                'name' => $payer->name,
                'payer_type' => $payer->payer_type->value,
                'status' => $payer->status->value,
            ],
        );

        return $payer->fresh();
    }
}
