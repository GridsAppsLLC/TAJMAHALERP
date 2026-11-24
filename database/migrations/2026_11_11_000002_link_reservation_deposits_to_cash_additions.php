<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class LinkReservationDepositsToCashAdditions extends Migration
{
    public function up()
    {
        Schema::table('cash_additions', function (Blueprint $table) {
            $table->integer('reservation_deposit_id')->nullable()->index();
            // Deposits can include cents; the old cash column rounded to whole units.
            $table->decimal('amount', 14, 2)->change();
        });

        // Existing deposits still held must also appear in extra cash.
        \App\Models\ReservationDeposit::where('status', \App\Models\ReservationDeposit::STATUS_ACTIVE)
            ->where('amount', '>', 0)->chunkById(200, function ($deposits) {
                foreach ($deposits as $deposit) {
                    app(\App\Services\ReservationDepositCashService::class)->sync($deposit);
                }
            });
    }

    public function down()
    {
        \Illuminate\Support\Facades\DB::table('cash_additions')->whereNotNull('reservation_deposit_id')->delete();
        Schema::table('cash_additions', function (Blueprint $table) {
            $table->dropColumn('reservation_deposit_id');
        });
    }
}
