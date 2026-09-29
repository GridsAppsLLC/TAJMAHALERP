<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddRewardPointsEnabledToProductsTable extends Migration
{
    public function up()
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'reward_points_enabled')) {
                $table->boolean('reward_points_enabled')->default(1)->after('is_active');
            }
        });
    }

    public function down()
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'reward_points_enabled')) {
                $table->dropColumn('reward_points_enabled');
            }
        });
    }
}
