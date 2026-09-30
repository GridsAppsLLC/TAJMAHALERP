<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The dollar transfers (حوالات) paid for a Turkey shipment, each at its own exchange rate.
 * The shipment's rate before expenses is their weighted average.
 */
class CreateTurkeyShipmentTransfersTable extends Migration
{
    public function up()
    {
        Schema::create('turkey_shipment_transfers', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->integer('turkey_shipment_id')->index('turkey_transfer_shipment_id');
            $table->date('date')->nullable();
            $table->decimal('amount_usd', 15, 2)->default(0);
            $table->decimal('exchange_rate', 15, 3)->default(0);
            $table->string('notes', 192)->nullable();
            $table->timestamps(6);
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('turkey_shipment_transfers');
    }
}
