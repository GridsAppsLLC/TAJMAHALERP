<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTypeToCashAdditionsTable extends Migration
{
    public function up()
    {
        Schema::table('cash_additions', function (Blueprint $table) {
            if (!Schema::hasColumn('cash_additions', 'type')) {
                $table->string('type', 32)->default('addition')->after('date')->index('cash_addition_type');
            }
        });
    }

    public function down()
    {
        Schema::table('cash_additions', function (Blueprint $table) {
            if (Schema::hasColumn('cash_additions', 'type')) {
                $table->dropIndex('cash_addition_type');
                $table->dropColumn('type');
            }
        });
    }
}
