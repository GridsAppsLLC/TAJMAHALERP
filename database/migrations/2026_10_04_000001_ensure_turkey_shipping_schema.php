<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EnsureTurkeyShippingSchema extends Migration
{
    public function up()
    {
        if (Schema::hasTable('turkey_shipments') && !Schema::hasColumn('turkey_shipments', 'shipping_worker_name')) {
            Schema::table('turkey_shipments', function (Blueprint $table) {
                $table->string('shipping_worker_name', 192)->nullable()->after('date')->index('turkey_shipping_worker_name');
            });
        }

        if (!Schema::hasTable('turkey_shipment_transfers')) {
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
    }

    public function down()
    {
        if (Schema::hasTable('turkey_shipments') && Schema::hasColumn('turkey_shipments', 'shipping_worker_name')) {
            Schema::table('turkey_shipments', function (Blueprint $table) {
                $table->dropIndex('turkey_shipping_worker_name');
                $table->dropColumn('shipping_worker_name');
            });
        }

        Schema::dropIfExists('turkey_shipment_transfers');
    }
}
