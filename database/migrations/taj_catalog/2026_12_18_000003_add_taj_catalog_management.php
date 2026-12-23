<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AddTajCatalogManagement extends Migration
{
    public function up()
    {
        Schema::table('taj_catalog_fields', function (Blueprint $t) {
            $t->json('category_ids')->nullable();
        });
        Schema::table('taj_catalog_options', function (Blueprint $t) {
            $t->unsignedInteger('position')->default(100);
            $t->string('image_path')->nullable();
            $t->string('rule_key', 50)->nullable();
        });
        foreach (['New arrivals','Best sellers','Trending','Last piece','Back in stock','Under 50 ILS','Under 100 ILS'] as $rule) {
            DB::table('taj_catalog_options')->where('field','collection')->where('en',$rule)->update(['rule_key'=>$rule]);
        }
    }

    public function down()
    {
        Schema::table('taj_catalog_options', function (Blueprint $t) {
            $t->dropColumn(['position', 'image_path', 'rule_key']);
        });
        Schema::table('taj_catalog_fields', function (Blueprint $t) {
            $t->dropColumn('category_ids');
        });
    }
}
