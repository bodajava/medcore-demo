<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\SupplierReturnStatus;
use App\Exceptions\Procurement\InvalidSupplierReturnTransitionException;
use App\Models\SupplierReturn;
use App\Models\User;
use App\Services\Audit\AuditService;

class CloseSupplierReturnAction
{
    public function __construct(private readonly AuditService $audit) {}

    public function execute(SupplierReturn $return, User $user): SupplierReturn
    {
        if ($return->status !== SupplierReturnStatus::Credited) {
            throw new InvalidSupplierReturnTransitionException('Only credited supplier returns can be closed.');
        }

        $return->update(['status' => SupplierReturnStatus::Closed->value]);

        $this->audit->record($user, 'supplier_return.closed', 'supplier_return', $return->id, $return->uuid, [
            'number' => $return->return_number,
        ]);

        return $return->fresh();
    }
}
