<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\User;
use App\Services\Tenant\TenantContext;
use Illuminate\Support\Facades\Request;

class AuditService
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function record(
        ?User $user,
        string $action,
        ?string $entityType = null,
        ?int $entityId = null,
        ?string $entityUuid = null,
        array $metadata = [],
    ): void {
        AuditLog::query()->create([
            'company_id' => $this->resolveCompanyId(),
            'user_id' => $user?->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'entity_uuid' => $entityUuid,
            'metadata' => $metadata === [] ? null : $metadata,
            'ip' => Request::ip(),
        ]);
    }

    private function resolveCompanyId(): ?int
    {
        $uuid = $this->tenantContext->getCompanyUuid();
        if ($uuid === null) {
            return null;
        }

        return Company::query()->where('uuid', $uuid)->value('id');
    }
}
