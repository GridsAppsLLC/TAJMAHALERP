<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddReasonToCashAdditionsTable extends Migration
{
    public function up()
    {
        Schema::table('cash_additions', function (Blueprint $table) {
            if (!Schema::hasColumn('cash_additions', 'reason')) {
                $table->string('reason', 192)->nullable()->after('order_number')->index('cash_addition_reason');
            }
        });
    }

    public function down()
    {
        Schema::table('cash_additions', function (Blueprint $table) {
            if (Schema::hasColumn('cash_additions', 'reason')) {
                $table->dropIndex('cash_addition_reason');
                $table->dropColumn('reason');
            }
        });
    }
}
