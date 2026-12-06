<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReservationDepositEventsTable extends Migration
{
    public function up()
    {
        Schema::table('reservation_deposits', function (Blueprint $table) {
            $table->integer('root_deposit_id')->nullable()->index();
        });
        Schema::create('reservation_deposit_events', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->integer('root_deposit_id')->index();
            $table->integer('deposit_id')->index();
            $table->string('action', 24);
            $table->decimal('amount', 14, 2);
            $table->decimal('balance_after', 14, 2);
            $table->integer('actor_id')->nullable();
            $table->integer('sale_id')->nullable();
            $table->string('sale_ref', 192)->nullable();
            $table->timestamp('created_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('reservation_deposit_events');
        Schema::table('reservation_deposits', function (Blueprint $table) {
            $table->dropColumn('root_deposit_id');
        });
    }
}
