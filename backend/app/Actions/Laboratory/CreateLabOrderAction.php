<?php

declare(strict_types=1);

namespace App\Actions\Laboratory;

use App\Enums\LabItemStatus;
use App\Enums\LabOrderPriority;
use App\Enums\LabOrderStatus;
use App\Models\LabOrder;
use App\Models\LabOrderItem;
use App\Models\User;
use App\Services\DocumentNumberService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateLabOrderAction
{
    public function __construct(private readonly DocumentNumberService $numbers) {}

    /**
     * @param  array{
     *     company_id: int,
     *     branch_id?: int|null,
     *     patient_id: int,
     *     doctor_id?: int|null,
     *     appointment_id?: int|null,
     *     priority?: string,
     *     clinical_notes?: string|null,
     *     items: non-empty-array<int, array{lab_test_catalog_id: int}>
     * }  $data
     */
    public function execute(array $data, User $user): LabOrder
    {
        return DB::transaction(function () use ($data, $user): LabOrder {
            $order = LabOrder::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $data['company_id'],
                'branch_id' => $data['branch_id'] ?? null,
                'patient_id' => $data['patient_id'],
                'doctor_id' => $data['doctor_id'] ?? null,
                'appointment_id' => $data['appointment_id'] ?? null,
                'order_number' => $this->numbers->generate('LAB', 'lab_orders'),
                'priority' => LabOrderPriority::from($data['priority'] ?? LabOrderPriority::Routine->value),
                'status' => LabOrderStatus::Ordered,
                'clinical_notes' => $data['clinical_notes'] ?? null,
                'ordered_at' => now(),
                'ordered_by' => $user->id,
            ]);

            foreach ($data['items'] as $item) {
                LabOrderItem::query()->create([
                    'lab_order_id' => $order->id,
                    'lab_test_catalog_id' => $item['lab_test_catalog_id'],
                    'status' => LabItemStatus::Pending,
                ]);
            }

            return $order->fresh();
        });
    }
}
