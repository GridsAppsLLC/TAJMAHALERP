<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateCashMovementReasonsTable extends Migration
{
    public function up()
    {
        Schema::create('cash_movement_reasons', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->string('name', 192);
            $table->string('type', 32)->default('addition')->index('cash_movement_reason_type');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        foreach (['تحاصيل اونلاين', 'طلبيه داخليه', 'عربونات', 'الحجز', 'كاش خارجي', 'اخرى'] as $name) {
            DB::table('cash_movement_reasons')->insert([
                'name' => $name,
                'type' => 'addition',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach (['مصروف كاش', 'تصحيح رصيد', 'استرجاع مبلغ', 'اخرى'] as $name) {
            DB::table('cash_movement_reasons')->insert([
                'name' => $name,
                'type' => 'deduction',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down()
    {
        Schema::dropIfExists('cash_movement_reasons');
    }
}
