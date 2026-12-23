<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTajCatalogFields extends Migration
{
    public function up()
    {
        Schema::create('taj_catalog_fields', function (Blueprint $table) {
            $table->string('field', 40)->primary();
            $table->string('ar', 80)->unique();
            $table->string('en', 80)->unique();
        });
    }

    public function down()
    {
        Schema::dropIfExists('taj_catalog_fields');
    }
}
