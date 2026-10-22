<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddCurrencyToEmployeeWageEntriesTable extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('employee_wage_entries', 'currency')) {
            Schema::table('employee_wage_entries', function (Blueprint $table) {
                $table->string('currency', 3)->default('ILS')->after('signed_amount')->index();
            });
        }

        if (!Schema::hasColumn('employee_wage_cycles', 'currency_totals')) {
            Schema::table('employee_wage_cycles', function (Blueprint $table) {
                // Net balance per currency, e.g. {"ILS": 120, "USD": 33.3}
                $table->text('currency_totals')->nullable()->after('net_total');
            });
        }

        // Fees posted by shipping before entries had a currency
        DB::table('employee_wage_entries')
            ->whereIn('id', DB::table('turkey_shipments')->whereNotNull('employee_wage_entry_id')->pluck('employee_wage_entry_id'))
            ->update(['currency' => 'USD']);
        DB::table('employee_wage_entries')
            ->whereIn('id', DB::table('jordan_shipments')->whereNotNull('employee_wage_entry_id')->pluck('employee_wage_entry_id'))
            ->update(['currency' => 'JOD']);
        DB::table('employee_wage_entries')->where('notes', 'LIKE', 'أجرة شحن تركيا%')->update(['currency' => 'USD']);
        DB::table('employee_wage_entries')->where('notes', 'LIKE', 'نسبة المتسوق شحنة الأردن%')->update(['currency' => 'JOD']);

        // A reversal is in the currency of the entry it cancels
        DB::table('employee_wage_entries as reversal')
            ->join('employee_wage_entries as original', 'original.id', '=', 'reversal.reversal_of_id')
            ->update(['reversal.currency' => DB::raw('original.currency')]);
    }

    public function down()
    {
        Schema::table('employee_wage_entries', function (Blueprint $table) {
            $table->dropIndex(['currency']);
            $table->dropColumn('currency');
        });
        Schema::table('employee_wage_cycles', function (Blueprint $table) {
            $table->dropColumn('currency_totals');
        });
    }
}
