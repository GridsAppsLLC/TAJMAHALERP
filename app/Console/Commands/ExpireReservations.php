<?php

namespace App\Console\Commands;

use App\Services\ReservationsService;
use Illuminate\Console\Command;

class ExpireReservations extends Command
{
    protected $signature = 'reservations:expire';
    protected $description = 'Mark elapsed, undelivered reservations expired without changing cash or deposit balances';

    public function handle(ReservationsService $reservations): int
    {
        $count = $reservations->expireOldReservations();
        $this->info("Expired reservations: {$count}");
        return 0;
    }
}
