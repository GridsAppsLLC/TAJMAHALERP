<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;

/**
 * Single response shape for /api/v1.
 *
 * Success: { "data": ..., "meta": {...} }
 * Error:   { "error": { "code": "not_found", "message": "...", "details": {...} } }
 */
class ApiResponse
{
    public static function success($data = null, int $status = 200, array $meta = []): JsonResponse
    {
        $body = ['data' => $data];
        if (!empty($meta)) {
            $body['meta'] = $meta;
        }

        return response()->json($body, $status);
    }

    public static function error(string $code, string $message, int $status, array $details = [], array $headers = []): JsonResponse
    {
        $error = ['code' => $code, 'message' => $message];
        if (!empty($details)) {
            $error['details'] = $details;
        }

        return response()->json(['error' => $error], $status, $headers);
    }
}
