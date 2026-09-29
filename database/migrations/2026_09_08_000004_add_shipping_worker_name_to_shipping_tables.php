<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddShippingWorkerNameToShippingTables extends Migration
{
    public function up()
    {
        Schema::table('turkey_shipments', function (Blueprint $table) {
            $table->string('shipping_worker_name', 192)->nullable()->after('date')->index('turkey_shipping_worker_name');
        });

        Schema::table('jordan_shipments', function (Blueprint $table) {
            $table->string('shipping_worker_name', 192)->nullable()->after('date')->index('jordan_shipping_worker_name');
        });

        Schema::table('china_containers', function (Blueprint $table) {
            $table->string('shipping_worker_name', 192)->nullable()->after('date')->index('china_shipping_worker_name');
        });
    }

    public function down()
    {
        Schema::table('turkey_shipments', function (Blueprint $table) {
            $table->dropIndex('turkey_shipping_worker_name');
            $table->dropColumn('shipping_worker_name');
        });

        Schema::table('jordan_shipments', function (Blueprint $table) {
            $table->dropIndex('jordan_shipping_worker_name');
            $table->dropColumn('shipping_worker_name');
        });

        Schema::table('china_containers', function (Blueprint $table) {
            $table->dropIndex('china_shipping_worker_name');
            $table->dropColumn('shipping_worker_name');
        });
    }
}
