<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateChinaContainerEntriesTable extends Migration
{
    public function up()
    {
        Schema::create('china_container_entries', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->integer('china_container_id')->index('china_entry_container_id');
            $table->string('category', 192);
            $table->integer('quantity')->default(0);
            $table->decimal('unit_price_rmb', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps(6);
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('china_container_entries');
    }
}
