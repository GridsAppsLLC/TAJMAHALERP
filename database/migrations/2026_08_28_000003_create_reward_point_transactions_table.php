<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRewardPointTransactionsTable extends Migration
{
    public function up()
    {
        Schema::create('reward_point_transactions', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('client_id')->index();
            $table->integer('sale_id')->nullable()->index();
            $table->integer('sale_return_id')->nullable()->index();
            $table->integer('user_id')->nullable()->index();
            $table->string('type', 30)->index();
            $table->integer('points');
            $table->integer('balance_after')->default(0);
            $table->float('currency_value', 10, 2)->default(0);
            $table->text('description')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps(6);
        });
    }

    public function down()
    {
        Schema::dropIfExists('reward_point_transactions');
    }
}
