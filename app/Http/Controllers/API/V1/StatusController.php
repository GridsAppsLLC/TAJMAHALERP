<?php

namespace App\Http\Controllers\API\V1;

use Carbon\Carbon;

class StatusController extends Controller
{
    // Health check for the store, the app and uptime monitors. Touches no database.
    public function ping()
    {
        return $this->success([
            'status' => 'ok',
            'version' => 'v1',
            'server_time' => Carbon::now()->toIso8601String(),
        ]);
    }
}
