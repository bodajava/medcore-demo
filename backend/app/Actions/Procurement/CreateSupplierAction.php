<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\SupplierStatus;
use App\Models\Company;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\DocumentNumberService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateSupplierAction
{
    public function __construct(
        private readonly DocumentNumberService $numbers,
        private readonly AuditService $audit,
    ) {}

    /**
     * @param  array{
     *     code?: string|null,
     *     name: string,
     *     name_ar?: string|null,
     *     tax_number?: string|null,
     *     registration_number?: string|null,
     *     email?: string|null,
     *     phone?: string|null,
     *     address?: array<string, mixed>|null,
     *     payment_terms_days?: int|null,
     *     currency?: string|null,
     *     credit_limit?: string|float|null,
     *     lead_time_days?: int|null,
     *     rating?: int|null,
     *     status?: string|null,
     *     contacts?: array<int, array{name: string, job_title?: string|null, email?: string|null, phone?: string|null, is_primary?: bool}>|null,
     * }  $data
     */
    public function execute(Company $company, array $data, User $user): Supplier
    {
        return DB::transaction(function () use ($company, $data, $user): Supplier {
            $supplier = Supplier::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $company->id,
                'code' => $data['code'] ?? $this->numbers->generate('SUP', 'suppliers'),
                'name' => $data['name'],
                'name_ar' => $data['name_ar'] ?? null,
                'tax_number' => $data['tax_number'] ?? null,
                'registration_number' => $data['registration_number'] ?? null,
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'payment_terms_days' => $data['payment_terms_days'] ?? 0,
                'currency' => $data['currency'] ?? $company->currency,
                'credit_limit' => $data['credit_limit'] ?? null,
                'lead_time_days' => $data['lead_time_days'] ?? null,
                'rating' => $data['rating'] ?? null,
                'status' => $data['status'] ?? SupplierStatus::Active->value,
                'created_by' => $user->id,
            ]);

            if (! empty($data['contacts'])) {
                foreach ($data['contacts'] as $contact) {
                    $supplier->contacts()->create([
                        'name' => $contact['name'],
                        'job_title' => $contact['job_title'] ?? null,
                        'email' => $contact['email'] ?? null,
                        'phone' => $contact['phone'] ?? null,
                        'is_primary' => $contact['is_primary'] ?? false,
                    ]);
                }
            }

            $this->audit->record($user, 'supplier.created', 'supplier', $supplier->id, $supplier->uuid, [
                'name' => $supplier->name,
            ]);

            return $supplier->load('contacts');
        });
    }
}
