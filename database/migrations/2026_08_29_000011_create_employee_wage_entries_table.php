<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEmployeeWageEntriesTable extends Migration
{
    public function up()
    {
        Schema::create('employee_wage_entries', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->string('Ref', 64)->unique();
            $table->integer('employee_wage_account_id')->index();
            $table->integer('employee_wage_cycle_id')->index();
            $table->date('date')->index();
            $table->string('type', 64)->index();
            $table->string('calculation_method', 32)->default('fixed')->index();
            $table->float('base_amount', 10, 2)->default(0);
            $table->float('rate', 10, 2)->nullable();
            $table->float('amount', 10, 2);
            $table->float('signed_amount', 10, 2);
            $table->float('balance_after', 10, 2)->default(0);
            $table->text('notes')->nullable();
            $table->integer('created_by')->index();
            $table->integer('reversal_of_id')->nullable()->index();
            $table->text('reversal_reason')->nullable();
            $table->timestamps(6);
        });
    }

    public function down()
    {
        Schema::dropIfExists('employee_wage_entries');
    }
}
