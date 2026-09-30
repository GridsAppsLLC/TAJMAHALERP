<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The employee list behind «مشتريات الموظفات»: one row per employee, picked from a dropdown,
 * so an account can no longer be opened twice under a slightly different name or code.
 */
class CreatePurchaseEmployeesTable extends Migration
{
    public function up()
    {
        Schema::create('purchase_employees', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->string('name', 192)->index('purchase_employees_name');
            $table->string('code', 64)->nullable()->index('purchase_employees_code');
            $table->string('phone', 64)->nullable();
            $table->boolean('is_active')->default(1);
            $table->text('notes')->nullable();
            $table->timestamps(6);
            $table->softDeletes();
        });

        Schema::table('employee_purchase_accounts', function (Blueprint $table) {
            $table->integer('employee_id')->nullable()->after('Ref')->index('employee_purchase_employee_id');
            // A new cycle may open in the same month once the previous one is approved.
            $table->dropUnique('employee_purchase_employee_month_unique');
        });
    }

    public function down()
    {
        Schema::table('employee_purchase_accounts', function (Blueprint $table) {
            $table->dropIndex('employee_purchase_employee_id');
            $table->dropColumn('employee_id');
            $table->unique(['employee_name', 'employee_code', 'month'], 'employee_purchase_employee_month_unique');
        });
        Schema::dropIfExists('purchase_employees');
    }
}
