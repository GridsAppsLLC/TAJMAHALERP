<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class SplitReturnRefsIntoRtpAndRts extends Migration
{
    public function up()
    {
        // Sale and purchase returns both used RT_; they now get RTP_ and RTS_.
        DB::table('sale_returns')
            ->where('Ref', 'LIKE', 'RT\_%')
            ->update(['Ref' => DB::raw("CONCAT('RTP', SUBSTRING(Ref, 3))")]);

        DB::table('purchase_returns')
            ->where('Ref', 'LIKE', 'RT\_%')
            ->update(['Ref' => DB::raw("CONCAT('RTS', SUBSTRING(Ref, 3))")]);
    }

    public function down()
    {
        DB::table('sale_returns')
            ->where('Ref', 'LIKE', 'RTP\_%')
            ->update(['Ref' => DB::raw("CONCAT('RT', SUBSTRING(Ref, 4))")]);

        DB::table('purchase_returns')
            ->where('Ref', 'LIKE', 'RTS\_%')
            ->update(['Ref' => DB::raw("CONCAT('RT', SUBSTRING(Ref, 4))")]);
    }
}
