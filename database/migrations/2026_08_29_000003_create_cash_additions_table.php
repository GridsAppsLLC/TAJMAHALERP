<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCashAdditionsTable extends Migration
{
    public function up()
    {
        Schema::create('cash_additions', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->string('Ref', 192)->unique();
            $table->timestamp('date');
            $table->integer('user_id')->index('cash_addition_user_id');
            $table->integer('created_by')->index('cash_addition_created_by');
            $table->integer('sale_id')->nullable()->index('cash_addition_sale_id');
            $table->string('sale_ref', 192)->nullable()->index('cash_addition_sale_ref');
            $table->string('order_number', 192)->nullable()->index('cash_addition_order_number');
            $table->string('reason', 192)->nullable()->index('cash_addition_reason');
            $table->string('delivery_employee', 192)->nullable()->index('cash_addition_delivery_employee');
            $table->float('amount', 10, 0);
            $table->string('status', 32)->default('active')->index('cash_addition_status');
            $table->text('notes')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->integer('canceled_by')->nullable()->index('cash_addition_canceled_by');
            $table->timestamp('canceled_at')->nullable();
            $table->timestamps(6);
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('cash_additions');
    }
}
