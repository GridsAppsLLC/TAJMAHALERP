<?php

namespace Tests\Unit;

use App\Services\ReservationsService;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class ReservationExpiryTest extends TestCase
{
    public function test_duration_can_be_extended_and_shortened_from_booking_date(): void
    {
        $service = new ReservationsService();
        $start = Carbon::parse('2026-12-01 10:30:45');
        $old = $start->copy()->addDays(3);

        $this->assertSame('2026-12-08 10:30:45', $service->updatedExpiry($start, $old, 7)->toDateTimeString());
        $this->assertSame('2026-12-03 10:30:45', $service->updatedExpiry($start, $old, 2)->toDateTimeString());
        $this->assertSame('2026-12-01 10:30:45', $start->toDateTimeString());
    }

    public function test_unchanged_duration_preserves_exact_expiry_including_null(): void
    {
        $service = new ReservationsService();
        $start = Carbon::parse('2026-12-01 10:30:45');
        $old = $start->copy()->addDays(3)->addMinutes(17);
        $this->assertSame($old, $service->updatedExpiry($start, $old));
        $this->assertNull($service->updatedExpiry($start, null));
    }

    public function test_legacy_explicit_expiry_remains_supported(): void
    {
        $service = new ReservationsService();
        $start = Carbon::parse('2026-12-01 10:30:45');
        $old = $start->copy()->addDays(3);
        $this->assertSame('2026-12-04 10:30:00', $service->updatedExpiry($start, $old, 1, '2026-12-04 10:30')->toDateTimeString());
    }
}
