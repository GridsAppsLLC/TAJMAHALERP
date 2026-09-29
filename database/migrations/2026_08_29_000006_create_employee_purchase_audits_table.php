<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEmployeePurchaseAuditsTable extends Migration
{
    public function up()
    {
        Schema::create('employee_purchase_audits', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->integer('employee_purchase_account_id')->index('employee_purchase_audit_account_id');
            $table->integer('employee_purchase_detail_id')->nullable()->index('employee_purchase_audit_detail_id');
            $table->integer('user_id')->index('employee_purchase_audit_user_id');
            $table->string('action', 64)->index('employee_purchase_audit_action');
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->timestamps(6);
        });
    }

    public function down()
    {
        Schema::dropIfExists('employee_purchase_audits');
    }
}
