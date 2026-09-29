<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEmployeePurchaseDetailsTable extends Migration
{
    public function up()
    {
        Schema::create('employee_purchase_details', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->timestamp('date');
            $table->integer('employee_purchase_account_id')->index('employee_purchase_detail_account_id');
            $table->integer('product_id')->index('employee_purchase_detail_product_id');
            $table->integer('product_variant_id')->nullable()->index('employee_purchase_detail_variant_id');
            $table->integer('sale_unit_id')->nullable()->index('employee_purchase_detail_sale_unit_id');
            $table->string('status', 32)->default('held')->index('employee_purchase_detail_status');
            $table->float('price', 10, 0);
            $table->float('discount', 10, 0)->default(0);
            $table->float('quantity', 10, 0);
            $table->float('total', 10, 0);
            $table->string('color', 128)->nullable();
            $table->string('size', 128)->nullable();
            $table->integer('added_by')->index('employee_purchase_detail_added_by');
            $table->timestamps(6);
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('employee_purchase_details');
    }
}
