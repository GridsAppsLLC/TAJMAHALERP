<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddEmployeeWageEntryIdToTurkeyShipmentsTable extends Migration
{
    public function up()
    {
        if (Schema::hasColumn('turkey_shipments', 'employee_wage_entry_id')) {
            return;
        }

        Schema::table('turkey_shipments', function (Blueprint $table) {
            // The wage entry that paid the shipping worker's fee for this shipment
            $table->integer('employee_wage_entry_id')->nullable()->after('shipping_worker_name')->index();
        });
    }

    public function down()
    {
        Schema::table('turkey_shipments', function (Blueprint $table) {
            $table->dropIndex(['employee_wage_entry_id']);
            $table->dropColumn('employee_wage_entry_id');
        });
    }
}
