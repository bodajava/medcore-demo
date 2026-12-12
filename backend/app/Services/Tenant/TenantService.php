<?php

declare(strict_types=1);

namespace App\Services\Tenant;

use App\Exceptions\Tenant\TenantContextRequiredException;
use App\Models\Branch;
use App\Models\Company;

class TenantService
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function activeCompanyId(): int
    {
        $uuid = $this->activeCompanyUuid();

        return Company::query()->where('uuid', $uuid)->value('id')
            ?? throw new TenantContextRequiredException('Active company not found.');
    }

    public function activeCompanyUuid(): string
    {
        $uuid = $this->tenantContext->getCompanyUuid();

        if ($uuid === null) {
            throw new TenantContextRequiredException('Tenant context is required. Use PUT /api/v1/auth/context to set active company.');
        }

        return $uuid;
    }

    public function activeBranchId(): ?int
    {
        $uuid = $this->tenantContext->getBranchUuid();

        if ($uuid === null) {
            return null;
        }

        return Branch::query()->where('uuid', $uuid)->value('id');
    }

    public function activeBranchUuid(): ?string
    {
        return $this->tenantContext->getBranchUuid();
    }

    public function hasContext(): bool
    {
        return $this->tenantContext->hasContext();
    }
}
