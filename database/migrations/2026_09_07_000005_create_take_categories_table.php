<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTakeCategoriesTable extends Migration
{
    public function up()
    {
        Schema::create('take_categories', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->integer('user_id')->index('take_category_user_id');
            $table->string('name', 192);
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('takes', function (Blueprint $table) {
            $table->integer('take_category_id')->nullable()->index('take_category_id')->after('warehouse_id');
        });
    }

    public function down()
    {
        Schema::table('takes', function (Blueprint $table) {
            $table->dropIndex(['take_category_id']);
            $table->dropColumn('take_category_id');
        });

        Schema::dropIfExists('take_categories');
    }
}
