<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Responses\ApiResponse;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller as BaseController;

/**
 * Base controller for the public API (/api/v1).
 * Kept separate from App\Http\Controllers\BaseController, which serves the staff dashboard.
 */
abstract class Controller extends BaseController
{
    use ValidatesRequests;

    protected function success($data = null, int $status = 200, array $meta = []): JsonResponse
    {
        return ApiResponse::success($data, $status, $meta);
    }
}
