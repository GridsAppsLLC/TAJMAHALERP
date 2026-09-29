<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCashierDiscrepancyEntriesTable extends Migration
{
    public function up()
    {
        Schema::create('cashier_discrepancy_entries', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->string('Ref', 64)->unique();
            $table->integer('cycle_id')->index();
            $table->integer('cashier_id')->nullable()->index();
            $table->string('cashier_name', 192)->index();
            $table->date('date')->index();
            $table->string('shift', 64)->nullable()->index();
            $table->string('type', 32)->index();
            $table->float('amount', 10, 0);
            $table->float('signed_amount', 10, 0);
            $table->float('balance_after', 10, 0)->default(0);
            $table->string('cash_closing_ref', 128)->nullable()->index();
            $table->text('notes')->nullable();
            $table->integer('created_by')->index();
            $table->integer('reversal_of_id')->nullable()->index();
            $table->text('reversal_reason')->nullable();
            $table->timestamps(6);
        });
    }

    public function down()
    {
        Schema::dropIfExists('cashier_discrepancy_entries');
    }
}
