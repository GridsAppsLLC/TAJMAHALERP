<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTurkeyShipmentCompaniesTable extends Migration
{
    public function up()
    {
        Schema::create('turkey_shipment_companies', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->integer('turkey_shipment_id')->index('turkey_company_shipment_id');
            $table->string('name', 192);
            $table->decimal('purchases_usd', 15, 2)->default(0);
            $table->integer('high_price_pieces')->default(0);
            $table->integer('low_price_pieces')->default(0);
            $table->timestamps(6);
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('turkey_shipment_companies');
    }
}
