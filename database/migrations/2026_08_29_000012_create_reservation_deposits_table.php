<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReservationDepositsTable extends Migration
{
    public function up()
    {
        Schema::create('reservation_deposits', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->string('Ref', 64)->unique();
            $table->integer('reservation_id')->nullable()->index();
            $table->integer('client_id')->index();
            $table->integer('received_by')->index();
            $table->float('amount', 10, 2);
            $table->float('reservation_total', 10, 2)->default(0);
            $table->float('remaining_amount', 10, 2)->default(0);
            $table->string('Reglement', 192)->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->timestamp('paid_at')->nullable()->index();
            $table->timestamp('used_at')->nullable();
            $table->integer('used_by')->nullable()->index();
            $table->timestamp('refunded_at')->nullable();
            $table->integer('refunded_by')->nullable()->index();
            $table->integer('approved_by')->nullable()->index();
            $table->text('refund_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps(6);
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('reservation_deposits');
    }
}
