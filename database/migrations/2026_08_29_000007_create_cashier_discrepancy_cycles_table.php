<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCashierDiscrepancyCyclesTable extends Migration
{
    public function up()
    {
        Schema::create('cashier_discrepancy_cycles', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->string('Ref', 64)->unique();
            $table->string('status', 32)->default('open')->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->integer('closed_by')->nullable()->index();
            $table->float('total_overage', 10, 0)->default(0);
            $table->float('total_shortage', 10, 0)->default(0);
            $table->float('net_total', 10, 0)->default(0);
            $table->text('closing_notes')->nullable();
            $table->timestamps(6);
        });
    }

    public function down()
    {
        Schema::dropIfExists('cashier_discrepancy_cycles');
    }
}
