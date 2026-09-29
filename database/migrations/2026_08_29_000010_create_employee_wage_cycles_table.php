<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEmployeeWageCyclesTable extends Migration
{
    public function up()
    {
        Schema::create('employee_wage_cycles', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->string('Ref', 64)->unique();
            $table->integer('employee_wage_account_id')->index();
            $table->string('status', 32)->default('open')->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->integer('closed_by')->nullable()->index();
            $table->float('total_commissions', 10, 2)->default(0);
            $table->float('total_bonuses', 10, 2)->default(0);
            $table->float('total_additions', 10, 2)->default(0);
            $table->float('settled_amount', 10, 2)->default(0);
            $table->float('net_total', 10, 2)->default(0);
            $table->text('closing_notes')->nullable();
            $table->timestamps(6);
        });
    }

    public function down()
    {
        Schema::dropIfExists('employee_wage_cycles');
    }
}
