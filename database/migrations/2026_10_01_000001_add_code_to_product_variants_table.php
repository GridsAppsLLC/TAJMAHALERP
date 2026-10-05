<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddCodeToProductVariantsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('product_variants', 'code')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->string('code', 191)->nullable()->after('name')->index();
            });
        }

        // Give existing active variants a sub barcode
        $variants = DB::table('product_variants')
            ->whereNull('deleted_at')
            ->whereNull('code')
            ->orderBy('product_id')
            ->orderBy('id')
            ->get(['id', 'product_id']);

        foreach ($variants as $variant) {
            $code = generateVariantCode($variant->product_id);
            if ($code) {
                DB::table('product_variants')->where('id', $variant->id)->update(['code' => $code]);
            }
        }
    }

    public function down()
    {
        if (Schema::hasColumn('product_variants', 'code')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->dropColumn('code');
            });
        }
    }
}
