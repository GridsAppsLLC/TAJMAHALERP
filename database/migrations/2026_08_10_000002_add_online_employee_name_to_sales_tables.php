<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddOnlineEmployeeNameToSalesTables extends Migration
{
    public function up()
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->string('online_employee_name', 192)->nullable()->after('user_id');
        });

        Schema::table('sale_returns', function (Blueprint $table) {
            $table->string('online_employee_name', 192)->nullable()->after('user_id');
        });
    }

    public function down()
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn('online_employee_name');
        });

        Schema::table('sale_returns', function (Blueprint $table) {
            $table->dropColumn('online_employee_name');
        });
    }
}
