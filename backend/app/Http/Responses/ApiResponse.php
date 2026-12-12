<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class ApiResponse
{
    public static function success(
        mixed $data = null,
        ?array $meta = null,
        int $status = 200,
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'data' => $data,
            'error' => null,
            'meta' => array_merge([
                'timestamp' => now()->toIso8601ZuluString(),
                'requestId' => (string) request()->attributes->get('request_id', Str::uuid()->toString()),
            ], $meta ?? []),
        ], $status);
    }

    public static function error(
        string $code,
        string $message,
        int $status = 400,
        mixed $details = null,
    ): JsonResponse {
        $response = [
            'success' => false,
            'data' => null,
            'error' => [
                'code' => $code,
                'message' => $message,
                'details' => $details ?? (object) [],
            ],
            'meta' => [
                'timestamp' => now()->toIso8601ZuluString(),
                'requestId' => (string) request()->attributes->get('request_id', Str::uuid()->toString()),
            ],
        ];

        return response()->json($response, $status);
    }
}
