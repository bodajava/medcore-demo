<?php

declare(strict_types=1);

namespace App\Actions\Insurance;

use App\Models\InsurancePayer;
use App\Models\User;
use App\Services\Audit\AuditService;

class UpdateInsurancePayerAction
{
    public function __construct(private readonly AuditService $audit) {}

    public function execute(InsurancePayer $payer, array $data, User $user): InsurancePayer
    {
        $payer->update([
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
        ]);

        $this->audit->record(
            $user,
            'payer.updated',
            'insurance_payer',
            $payer->id,
            $payer->uuid,
            [
                'code' => $payer->code,
                'status' => $payer->status->value,
            ],
        );

        return $payer->fresh();
    }
}
