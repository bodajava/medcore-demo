<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AddRequestId
{
    private const MAX_ID_LENGTH = 64;

    private const SAFE_PATTERN = '/^[A-Za-z0-9._-]+$/';

    public function handle(Request $request, Closure $next): Response
    {
        $headerValue = $request->header('X-Request-Id');

        if ($headerValue !== null && $this->isValidRequestId($headerValue)) {
            $requestId = $headerValue;
        } else {
            $requestId = Str::uuid()->toString();
        }

        $request->attributes->set('request_id', $requestId);

        $response = $next($request);
        $response->headers->set('X-Request-Id', $requestId);

        return $response;
    }

    private function isValidRequestId(string $value): bool
    {
        if (strlen($value) > self::MAX_ID_LENGTH) {
            return false;
        }

        return preg_match(self::SAFE_PATTERN, $value) === 1;
    }
}
