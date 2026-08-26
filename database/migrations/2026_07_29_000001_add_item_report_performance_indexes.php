<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddItemReportPerformanceIndexes extends Migration
{
    public function up()
    {
        Schema::table('product_quantities', function (Blueprint $table) {
            $table->index(['product_id', 'created_at', 'deleted_at'], 'idx_item_report_product_quantities');
        });

        Schema::table('purchase_details', function (Blueprint $table) {
            $table->index(['product_id', 'created_at'], 'idx_item_report_purchase_details');
        });

        Schema::table('sale_details', function (Blueprint $table) {
            $table->index(['product_id', 'date'], 'idx_item_report_sale_details');
        });

        Schema::table('purchase_returns', function (Blueprint $table) {
            $table->index(['date'], 'idx_item_report_purchase_returns_date');
        });

        Schema::table('purchase_return_details', function (Blueprint $table) {
            $table->index(['product_id', 'purchase_return_id'], 'idx_item_report_purchase_return_details');
        });

        Schema::table('sale_returns', function (Blueprint $table) {
            $table->index(['date', 'user_id'], 'idx_item_report_sale_returns_date_user');
        });

        Schema::table('sale_return_details', function (Blueprint $table) {
            $table->index(['product_id', 'sale_return_id'], 'idx_item_report_sale_return_details');
        });

        Schema::table('product_warehouse', function (Blueprint $table) {
            $table->index(['product_id', 'deleted_at'], 'idx_item_report_product_warehouse');
        });
    }

    public function down()
    {
        Schema::table('product_quantities', function (Blueprint $table) {
            $table->dropIndex('idx_item_report_product_quantities');
        });

        Schema::table('purchase_details', function (Blueprint $table) {
            $table->dropIndex('idx_item_report_purchase_details');
        });

        Schema::table('sale_details', function (Blueprint $table) {
            $table->dropIndex('idx_item_report_sale_details');
        });

        Schema::table('purchase_returns', function (Blueprint $table) {
            $table->dropIndex('idx_item_report_purchase_returns_date');
        });

        Schema::table('purchase_return_details', function (Blueprint $table) {
            $table->dropIndex('idx_item_report_purchase_return_details');
        });

        Schema::table('sale_returns', function (Blueprint $table) {
            $table->dropIndex('idx_item_report_sale_returns_date_user');
        });

        Schema::table('sale_return_details', function (Blueprint $table) {
            $table->dropIndex('idx_item_report_sale_return_details');
        });

        Schema::table('product_warehouse', function (Blueprint $table) {
            $table->dropIndex('idx_item_report_product_warehouse');
        });
    }
}
