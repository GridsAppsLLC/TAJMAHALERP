<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class SwapReturnRefPrefixes extends Migration
{
    public function up()
    {
        // The split migration had them backwards: sale returns are RTS_, purchase returns RTP_.
        DB::table('sale_returns')
            ->where('Ref', 'LIKE', 'RTP\_%')
            ->update(['Ref' => DB::raw("CONCAT('RTS', SUBSTRING(Ref, 4))")]);

        DB::table('purchase_returns')
            ->where('Ref', 'LIKE', 'RTS\_%')
            ->update(['Ref' => DB::raw("CONCAT('RTP', SUBSTRING(Ref, 4))")]);
    }

    public function down()
    {
        DB::table('sale_returns')
            ->where('Ref', 'LIKE', 'RTS\_%')
            ->update(['Ref' => DB::raw("CONCAT('RTP', SUBSTRING(Ref, 4))")]);

        DB::table('purchase_returns')
            ->where('Ref', 'LIKE', 'RTP\_%')
            ->update(['Ref' => DB::raw("CONCAT('RTS', SUBSTRING(Ref, 4))")]);
    }
}
