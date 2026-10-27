<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class FixPieceUnitSpelling extends Migration
{
    public function up()
    {
        // The piece unit was saved as "قطعه"; the right spelling ends with a taa marbuta.
        DB::table('units')->where('name', 'قطعه')->update(['name' => 'قطعة']);
        DB::table('units')->where('ShortName', 'قطعه')->update(['ShortName' => 'قطعة']);
    }

    public function down()
    {
        DB::table('units')->where('name', 'قطعة')->update(['name' => 'قطعه']);
        DB::table('units')->where('ShortName', 'قطعة')->update(['ShortName' => 'قطعه']);
    }
}
