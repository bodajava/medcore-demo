<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\RBAC\PermissionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class PermissionMiddleware
{
    public function __construct(
        private readonly PermissionService $permissionService
    ) {}

    public function handle(Request $request, Closure $next, string $permissionCode): Response
    {
        $user = $request->user();
        if ($user === null) {
            throw new AccessDeniedHttpException('Unauthenticated.');
        }

        if (! $this->permissionService->hasPermission($user, $permissionCode)) {
            throw new AccessDeniedHttpException('Forbidden.');
        }

        return $next($request);
    }
}
