<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AllowStandaloneReservationDeposits extends Migration
{
    public function up()
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE reservation_deposits MODIFY reservation_id INT NULL');
        }
    }

    public function down()
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('UPDATE reservation_deposits SET reservation_id = 0 WHERE reservation_id IS NULL');
            DB::statement('ALTER TABLE reservation_deposits MODIFY reservation_id INT NOT NULL');
        }
    }
}
