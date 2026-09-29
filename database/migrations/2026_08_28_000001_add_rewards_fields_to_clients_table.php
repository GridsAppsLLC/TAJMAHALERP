<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddRewardsFieldsToClientsTable extends Migration
{
    public function up()
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->integer('reward_points')->default(0)->after('adresse');
            $table->integer('reward_points_earned')->default(0)->after('reward_points');
            $table->integer('reward_points_redeemed')->default(0)->after('reward_points_earned');
            $table->string('reward_status', 20)->default('active')->after('reward_points_redeemed');
            $table->timestamp('registered_at')->nullable()->after('reward_status');
            $table->index('phone', 'clients_phone_index');
            $table->index('code', 'clients_reward_card_index');
        });
    }

    public function down()
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropIndex('clients_phone_index');
            $table->dropIndex('clients_reward_card_index');
            $table->dropColumn([
                'reward_points',
                'reward_points_earned',
                'reward_points_redeemed',
                'reward_status',
                'registered_at',
            ]);
        });
    }
}
