<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateChinaContainersTable extends Migration
{
    public function up()
    {
        Schema::create('china_containers', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->string('Ref', 192)->unique();
            $table->string('number', 192)->nullable();
            $table->string('name', 192)->nullable();
            $table->date('date')->index('china_container_date');
            $table->string('barcode', 192)->nullable()->index('china_container_barcode');
            $table->decimal('rmb_rate', 15, 3)->default(0);
            $table->decimal('expense_factor', 15, 3)->default(0);
            $table->boolean('approved')->default(false);
            $table->text('notes')->nullable();
            $table->integer('created_by')->index('china_container_created_by');
            $table->timestamps(6);
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('china_containers');
    }
}
