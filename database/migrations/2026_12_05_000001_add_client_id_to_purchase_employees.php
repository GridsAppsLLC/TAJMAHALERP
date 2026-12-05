<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddClientIdToPurchaseEmployees extends Migration
{
    public function up()
    {
        Schema::table('purchase_employees', function (Blueprint $table) {
            $table->integer('client_id')->nullable()->unique();
            $table->foreign('client_id')->references('id')->on('clients')->onDelete('restrict');
        });
    }

    public function down()
    {
        Schema::table('purchase_employees', function (Blueprint $table) {
            $table->dropForeign(['client_id']);
            $table->dropUnique(['client_id']);
            $table->dropColumn('client_id');
        });
    }
}
