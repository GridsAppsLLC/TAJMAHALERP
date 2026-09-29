<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

class NormalizeChinaContainerNumbers extends Migration
{
    public function up()
    {
        DB::table('china_containers')
            ->orderBy('id')
            ->select('id')
            ->get()
            ->each(function ($container) {
                $number = 'CN' . str_pad($container->id, 4, '0', STR_PAD_LEFT);
                DB::table('china_containers')
                    ->where('id', $container->id)
                    ->update([
                        'number' => $number,
                        'barcode' => $number,
                        'rmb_rate' => 0,
                    ]);
            });

        Schema::table('china_containers', function (Blueprint $table) {
            $table->unique('number', 'china_container_number_unique');
        });
    }

    public function down()
    {
        Schema::table('china_containers', function (Blueprint $table) {
            $table->dropUnique('china_container_number_unique');
        });
    }
}
