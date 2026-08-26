<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddItemReportSortIndexes extends Migration
{
    public function up()
    {
        Schema::table('sale_details', function (Blueprint $table) {
            $table->index(['date', 'product_id'], 'idx_item_report_sale_details_date_product');
        });

        Schema::table('purchase_details', function (Blueprint $table) {
            $table->index(['created_at', 'product_id'], 'idx_item_report_purchase_details_date_product');
        });

        Schema::table('product_quantities', function (Blueprint $table) {
            $table->index(['created_at', 'deleted_at', 'product_id'], 'idx_item_report_product_quantities_date');
        });

        Schema::table('purchase_returns', function (Blueprint $table) {
            $table->index(['date', 'id'], 'idx_item_report_purchase_returns_date_id');
        });

        Schema::table('sale_returns', function (Blueprint $table) {
            $table->index(['date', 'id', 'user_id'], 'idx_item_report_sale_returns_date_id_user');
        });
    }

    public function down()
    {
        Schema::table('sale_details', function (Blueprint $table) {
            $table->dropIndex('idx_item_report_sale_details_date_product');
        });

        Schema::table('purchase_details', function (Blueprint $table) {
            $table->dropIndex('idx_item_report_purchase_details_date_product');
        });

        Schema::table('product_quantities', function (Blueprint $table) {
            $table->dropIndex('idx_item_report_product_quantities_date');
        });

        Schema::table('purchase_returns', function (Blueprint $table) {
            $table->dropIndex('idx_item_report_purchase_returns_date_id');
        });

        Schema::table('sale_returns', function (Blueprint $table) {
            $table->dropIndex('idx_item_report_sale_returns_date_id_user');
        });
    }
}
