<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Exceptions\Tenant\TenantContextRequiredException;
use App\Services\Tenant\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenantContext
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() === null) {
            return $next($request);
        }

        if (! $this->tenantContext->hasContext()) {
            throw new TenantContextRequiredException('Tenant context is required. Use PUT /api/v1/auth/context to set active company.');
        }

        return $next($request);
    }
}
