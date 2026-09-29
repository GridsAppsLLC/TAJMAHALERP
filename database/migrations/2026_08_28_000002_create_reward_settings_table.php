<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRewardSettingsTable extends Migration
{
    public function up()
    {
        Schema::create('reward_settings', function (Blueprint $table) {
            $table->increments('id');
            $table->boolean('is_enabled')->default(true);
            $table->float('points_per_currency', 10, 2)->default(1);
            $table->integer('points_per_discount_currency')->default(100);
            $table->integer('minimum_redeem_points')->default(500);
            $table->boolean('earn_after_discount')->default(true);
            $table->boolean('include_shipping')->default(false);
            $table->integer('points_expiry_days')->nullable()->default(365);
            $table->boolean('allow_redeem_during_promotions')->default(true);
            $table->timestamps(6);
        });
    }

    public function down()
    {
        Schema::dropIfExists('reward_settings');
    }
}
