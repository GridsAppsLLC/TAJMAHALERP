<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class DefaultPaperSizeToRoll extends Migration
{
    public function up()
    {
        // Labels are printed on the 5 x 2.5 cm roll, so the barcode page opens with it selected.
        DB::table('settings')->whereNull('deleted_at')->update(['paper_size' => 'style_roll']);
    }

    public function down()
    {
        DB::table('settings')->whereNull('deleted_at')->update(['paper_size' => 'style40']);
    }
}
