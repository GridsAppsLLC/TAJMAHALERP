<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class FixOfflineSalesWithOnlRef extends Migration
{
    public function up()
    {
        // The sale ref generator copied the last sale's prefix, so offline sales made after
        // an online store order got ONL_. Only checkout orders are marked 'Online Store'.
        DB::table('sales')
            ->where('Ref', 'LIKE', 'ONL\_%')
            ->where(function ($query) {
                $query->whereNull('online_employee_name')
                    ->orWhere('online_employee_name', '<>', 'Online Store');
            })
            ->update(['Ref' => DB::raw("CONCAT('SL', SUBSTRING(Ref, 4))")]);
    }

    public function down()
    {
        // Not reversible: the wrongly prefixed refs aren't recorded anywhere.
    }
}
