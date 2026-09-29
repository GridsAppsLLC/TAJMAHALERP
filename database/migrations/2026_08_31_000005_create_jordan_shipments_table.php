<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateJordanShipmentsTable extends Migration
{
    public function up()
    {
        Schema::create('jordan_shipments', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->string('Ref', 192)->unique();
            $table->date('date')->index('jordan_shipment_date');
            $table->string('status', 32)->default('draft')->index('jordan_shipment_status');
            $table->decimal('exchange_rate', 15, 3)->default(0);
            $table->decimal('first_class_shipping_rate', 15, 2)->default(0);
            $table->decimal('second_class_shipping_rate', 15, 2)->default(0);
            $table->decimal('transfer_fees_jod', 15, 2)->default(0);
            $table->decimal('shopper_rate', 15, 3)->default(0);
            $table->text('notes')->nullable();
            $table->integer('created_by')->index('jordan_shipment_created_by');
            $table->timestamps(6);
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('jordan_shipments');
    }
}
