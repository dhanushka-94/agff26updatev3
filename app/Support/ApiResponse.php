<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

class ApiResponse
{
    public static function make(array $payload, int $status = 200): JsonResponse
    {
        return response()->json($payload, $status, [], JSON_PRETTY_PRINT);
    }

    public static function error(int $status, string $message, string $error = 'Request failed'): JsonResponse
    {
        return self::make([
            'status' => 'error',
            'timestamp' => now()->format('Y-m-d H:i:s'),
            'message' => $message,
            'error' => $error,
        ], $status);
    }

    public static function envelope(array $data = [], array $meta = [], ?string $message = null): array
    {
        $payload = [
            'status' => 'success',
            'timestamp' => now()->format('Y-m-d H:i:s'),
            'data' => $data,
            'meta' => $meta,
        ];
        if ($message !== null) {
            $payload['message'] = $message;
        }
        return $payload;
    }

    public static function intOrNull(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        return (int) $value;
    }
}
