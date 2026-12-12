<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\SupplierReturnStatus;
use App\Exceptions\Procurement\InvalidSupplierReturnTransitionException;
use App\Models\SupplierReturn;
use App\Models\User;
use App\Services\Audit\AuditService;

class ApproveSupplierReturnAction
{
    public function __construct(private readonly AuditService $audit) {}

    public function execute(SupplierReturn $return, User $user): SupplierReturn
    {
        if ($return->status !== SupplierReturnStatus::Draft) {
            throw new InvalidSupplierReturnTransitionException('Only draft supplier returns can be approved.');
        }

        $return->update([
            'status' => SupplierReturnStatus::Approved->value,
            'approved_by' => $user->id,
        ]);

        $this->audit->record($user, 'supplier_return.approved', 'supplier_return', $return->id, $return->uuid, [
            'number' => $return->return_number,
        ]);

        return $return->fresh();
    }
}
