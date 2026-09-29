<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateJordanShipmentTransfersTable extends Migration
{
    public function up()
    {
        Schema::create('jordan_shipment_transfers', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('jordan_shipment_id')->index('jordan_transfer_shipment_id');
            $table->decimal('amount_jod', 15, 2)->default(0);
            $table->decimal('paid_nis', 15, 2)->default(0);
            $table->timestamps(6);
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('jordan_shipment_transfers');
    }
}
