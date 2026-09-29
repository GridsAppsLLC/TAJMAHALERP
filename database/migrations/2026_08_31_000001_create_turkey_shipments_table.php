<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTurkeyShipmentsTable extends Migration
{
    public function up()
    {
        Schema::create('turkey_shipments', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->string('Ref', 192)->unique();
            $table->date('date')->index('turkey_shipment_date');
            $table->integer('packages')->default(0);
            $table->decimal('exchange_rate', 15, 3)->default(0);
            $table->decimal('bank_fees_usd', 15, 2)->default(0);
            $table->decimal('local_transport_ils', 15, 2)->default(0);
            $table->decimal('external_transport_ils', 15, 2)->default(0);
            $table->decimal('previous_shipping_balance_usd', 15, 2)->default(0);
            $table->decimal('remaining_shipping_transfer_usd', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->integer('created_by')->index('turkey_shipment_created_by');
            $table->timestamps(6);
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('turkey_shipments');
    }
}
