<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEmployeeWageAccountsTable extends Migration
{
    public function up()
    {
        Schema::create('employee_wage_accounts', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->string('Ref', 64)->unique();
            $table->integer('employee_id')->nullable()->index();
            $table->string('employee_name', 192)->index();
            $table->string('account_type', 64)->default('percentage')->index();
            $table->float('default_rate', 10, 2)->nullable();
            $table->float('default_wage', 10, 2)->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->text('notes')->nullable();
            $table->integer('created_by')->index();
            $table->timestamps(6);
        });
    }

    public function down()
    {
        Schema::dropIfExists('employee_wage_accounts');
    }
}
