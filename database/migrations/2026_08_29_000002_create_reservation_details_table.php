<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReservationDetailsTable extends Migration
{
    public function up()
    {
        Schema::create('reservation_details', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->timestamp('date');
            $table->integer('reservation_id')->index('reservation_detail_reservation_id');
            $table->integer('product_id')->index('reservation_detail_product_id');
            $table->integer('product_variant_id')->nullable()->index('reservation_detail_variant_id');
            $table->integer('sale_unit_id')->nullable()->index('reservation_detail_sale_unit_id');
            $table->float('price', 10, 0);
            $table->float('TaxNet', 10, 0)->nullable();
            $table->string('tax_method', 192)->nullable()->default('1');
            $table->float('discount', 10, 0)->nullable();
            $table->string('discount_method', 192)->nullable()->default('1');
            $table->float('total', 10, 0);
            $table->float('quantity', 10, 0);
            $table->timestamps(6);
        });
    }

    public function down()
    {
        Schema::dropIfExists('reservation_details');
    }
}
