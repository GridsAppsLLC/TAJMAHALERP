<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCashAdditionEditsTable extends Migration
{
    public function up()
    {
        Schema::create('cash_addition_edits', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('cash_addition_id')->index();
            $table->unsignedInteger('edited_by')->index();
            $table->text('before_values');
            $table->text('after_values');
            $table->text('reason');
            $table->timestamp('created_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('cash_addition_edits');
    }
}
