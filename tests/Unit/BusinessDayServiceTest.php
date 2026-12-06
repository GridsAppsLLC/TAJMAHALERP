<?php

namespace Tests\Unit;

use App\Services\BusinessDayService;
use Carbon\Carbon;
use Tests\TestCase;

class BusinessDayServiceTest extends TestCase
{
    public function test_business_day_spans_midnight_and_resets_at_six(): void
    {
        config(['app.timezone' => 'Asia/Jerusalem']);
        $service = new BusinessDayService();
        foreach (['2026-12-06 00:00:00', '2026-12-06 05:59:59'] as $time) {
            [$start, $end] = $service->bounds(Carbon::parse($time, 'Asia/Jerusalem'));
            $this->assertSame('2026-12-05 06:00:00', $start->toDateTimeString());
            $this->assertSame('2026-12-06 05:59:59', $end->toDateTimeString());
        }
        [$start, $end] = $service->bounds(Carbon::parse('2026-12-06 06:00:00', 'Asia/Jerusalem'));
        $this->assertSame('2026-12-06 06:00:00', $start->toDateTimeString());
        $this->assertSame('2026-12-07 05:59:59', $end->toDateTimeString());
    }

    public function test_utc_input_is_converted_without_mutation_and_dst_keeps_local_cutoff(): void
    {
        config(['app.timezone' => 'Asia/Jerusalem']);
        $input = Carbon::parse('2026-03-26 22:00:00', 'UTC');
        [$start, $end] = (new BusinessDayService())->bounds($input);
        $this->assertSame('UTC', $input->timezoneName);
        $this->assertSame('06:00:00', $start->format('H:i:s'));
        $this->assertSame('05:59:59', $end->format('H:i:s'));
        $this->assertSame('Asia/Jerusalem', $end->timezoneName);
    }
}
