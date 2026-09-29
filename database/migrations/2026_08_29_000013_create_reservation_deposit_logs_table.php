<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReservationDepositLogsTable extends Migration
{
    public function up()
    {
        Schema::create('reservation_deposit_logs', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->integer('reservation_deposit_id')->index();
            $table->integer('user_id')->index();
            $table->string('action', 64)->index();
            $table->text('notes')->nullable();
            $table->timestamps(6);
        });
    }

    public function down()
    {
        Schema::dropIfExists('reservation_deposit_logs');
    }
}
