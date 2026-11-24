<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class LinkSalesToSourceQuotations extends Migration
{
    public function up()
    {
        Schema::table('sales', function (Blueprint $table) {
            // Nullable: ordinary sales do not originate from a quotation.
            // Unique: at most one sale may originate from each quotation.
            $table->integer('quotation_id')->nullable()->unique('sales_quotation_id_unique');
            $table->foreign('quotation_id', 'sales_quotation_id_foreign')
                ->references('id')->on('quotations')->onDelete('restrict');
        });
    }

    public function down()
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropForeign('sales_quotation_id_foreign');
            $table->dropUnique('sales_quotation_id_unique');
            $table->dropColumn('quotation_id');
        });
    }
}
