<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddEmployeeWageEntryIdToJordanShipmentsTable extends Migration
{
    public function up()
    {
        if (Schema::hasColumn('jordan_shipments', 'employee_wage_entry_id')) {
            return;
        }

        Schema::table('jordan_shipments', function (Blueprint $table) {
            // The wage entry that paid the shopper's commission to the shipping worker for this shipment
            $table->integer('employee_wage_entry_id')->nullable()->after('shipping_worker_name')->index();
        });
    }

    public function down()
    {
        Schema::table('jordan_shipments', function (Blueprint $table) {
            $table->dropIndex(['employee_wage_entry_id']);
            $table->dropColumn('employee_wage_entry_id');
        });
    }
}
