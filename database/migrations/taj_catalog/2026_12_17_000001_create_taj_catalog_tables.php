<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class CreateTajCatalogTables extends Migration
{
    public function up()
    {
        Schema::create('taj_catalog_options', function (Blueprint $t) {
            $t->increments('id');
            $t->string('field', 40);
            $t->string('ar', 100);
            $t->string('en', 100);
            $t->unique(['field', 'ar']);
        });
        Schema::create('taj_product_options', function (Blueprint $t) {
            $t->unsignedBigInteger('product_id');
            $t->unsignedInteger('option_id');
            $t->primary(['product_id', 'option_id']);
            $t->index(['option_id', 'product_id']);
            $t->foreign('option_id')->references('id')->on('taj_catalog_options');
        });
        $rows = [];
        foreach (config('taj_catalog.fields') as $field => $labels) {
            $translations = explode('|', $labels[3]);
            foreach (explode('|', $labels[2]) as $i => $ar) {
                $rows[] = ['field' => $field, 'ar' => $ar, 'en' => $translations[$i]];
            }
        }
        DB::table('taj_catalog_options')->insert($rows);
    }

    public function down()
    {
        Schema::dropIfExists('taj_product_options');
        Schema::dropIfExists('taj_catalog_options');
    }
}
