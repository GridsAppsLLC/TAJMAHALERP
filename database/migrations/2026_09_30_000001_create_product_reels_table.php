<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProductReelsTable extends Migration
{
    public function up()
    {
        Schema::create('product_reels', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->integer('product_id')->index('product_reels_product_id');
            // Bunny Stream video GUID; play/thumbnail URLs are built from it at read time.
            $table->string('bunny_video_id', 64)->index('product_reels_bunny_video_id');
            $table->string('title', 192)->nullable();
            $table->boolean('is_active')->default(1);
            $table->integer('sort_order')->default(0);
            $table->integer('created_by')->nullable();
            $table->timestamps(6);
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('product_reels');
    }
}
