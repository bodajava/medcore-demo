<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\RequisitionStatus;
use App\Models\Branch;
use App\Models\Company;
use App\Models\PurchaseRequisition;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\DocumentNumberService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreatePurchaseRequisitionAction
{
    public function __construct(
        private readonly DocumentNumberService $numbers,
        private readonly AuditService $audit,
    ) {}

    /**
     * @param  array{
     *     warehouse_id?: int|null,
     *     department?: string|null,
     *     needed_by?: string|null,
     *     priority?: string|null,
     *     lines: array<int, array{
     *         inventory_item_id: int,
     *         requested_quantity: string|float,
     *         unit?: string|null,
     *         estimated_unit_price?: string|float|null,
     *         justification?: string|null,
     *     }>,
     * }  $data
     */
    public function execute(Company $company, Branch $branch, array $data, User $user): PurchaseRequisition
    {
        return DB::transaction(function () use ($company, $branch, $data, $user): PurchaseRequisition {
            $requisition = PurchaseRequisition::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $company->id,
                'branch_id' => $branch->id,
                'warehouse_id' => $data['warehouse_id'] ?? null,
                'requisition_number' => $this->numbers->generate('REQ', 'purchase_requisitions'),
                'requested_by' => $user->id,
                'department' => $data['department'] ?? null,
                'needed_by' => $data['needed_by'] ?? null,
                'priority' => $data['priority'] ?? 'normal',
                'status' => RequisitionStatus::Draft->value,
            ]);

            foreach ($data['lines'] as $line) {
                $requisition->lines()->create([
                    'inventory_item_id' => $line['inventory_item_id'],
                    'requested_quantity' => (string) $line['requested_quantity'],
                    'unit' => $line['unit'] ?? 'unit',
                    'estimated_unit_price' => $line['estimated_unit_price'] ?? null,
                    'justification' => $line['justification'] ?? null,
                    'status' => 'pending',
                ]);
            }

            $this->audit->record($user, 'requisition.created', 'purchase_requisition', $requisition->id, $requisition->uuid, [
                'number' => $requisition->requisition_number,
                'line_count' => count($data['lines']),
            ]);

            return $requisition->load('lines.inventoryItem');
        });
    }
}
