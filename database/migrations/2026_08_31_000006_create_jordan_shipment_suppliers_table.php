<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateJordanShipmentSuppliersTable extends Migration
{
    public function up()
    {
        Schema::create('jordan_shipment_suppliers', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->integer('jordan_shipment_id')->index('jordan_supplier_shipment_id');
            $table->string('name', 192);
            $table->decimal('purchases_jod', 15, 2)->default(0);
            $table->integer('first_class_pieces')->default(0);
            $table->integer('second_class_pieces')->default(0);
            $table->timestamps(6);
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('jordan_shipment_suppliers');
    }
}
