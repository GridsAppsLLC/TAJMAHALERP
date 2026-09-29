<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEmployeePurchaseAccountsTable extends Migration
{
    public function up()
    {
        Schema::create('employee_purchase_accounts', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->string('Ref', 192)->unique();
            $table->string('employee_name', 192)->index('employee_purchase_employee_name');
            $table->string('employee_code', 64)->nullable()->index('employee_purchase_employee_code');
            $table->integer('warehouse_id')->index('employee_purchase_warehouse_id');
            $table->integer('user_id')->index('employee_purchase_user_id');
            $table->integer('approved_by')->nullable()->index('employee_purchase_approved_by');
            $table->integer('sale_id')->nullable()->index('employee_purchase_sale_id');
            $table->date('month')->index('employee_purchase_month');
            $table->string('status', 32)->default('open')->index('employee_purchase_status');
            $table->float('subtotal', 10, 0)->default(0);
            $table->float('discount_total', 10, 0)->default(0);
            $table->float('GrandTotal', 10, 0)->default(0);
            $table->float('salary_deducted_amount', 10, 0)->default(0);
            $table->float('salary_remaining_amount', 10, 0)->default(0);
            $table->string('salary_payment_status', 32)->default('pending')->index('employee_purchase_payment_status');
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps(6);
            $table->softDeletes();

            $table->unique(['employee_name', 'employee_code', 'month'], 'employee_purchase_employee_month_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('employee_purchase_accounts');
    }
}
