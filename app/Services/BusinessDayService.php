<?php

namespace App\Services;

use Carbon\Carbon;

class BusinessDayService
{
    // Inclusive bounds for the existing second-precision sales date columns.
    // Use calendar days in the shop timezone, not a fixed 24-hour duration.
    public function bounds(?Carbon $at = null): array
    {
        $now = $at ? $at->copy()->setTimezone(config('app.timezone')) : Carbon::now(config('app.timezone'));
        $start = $now->copy()->setTime(6, 0, 0);
        if ($now->lt($start)) {
            $start->subDay();
        }
        return [$start, $start->copy()->addDay()->subSecond()];
    }
}
