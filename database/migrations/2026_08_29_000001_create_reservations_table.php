<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReservationsTable extends Migration
{
    public function up()
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->string('Ref', 192)->unique();
            $table->integer('client_id')->index('reservation_client_id');
            $table->integer('warehouse_id')->index('reservation_warehouse_id');
            $table->integer('user_id')->index('reservation_user_id');
            $table->integer('delivered_by')->nullable()->index('reservation_delivered_by');
            $table->timestamp('date');
            $table->timestamp('expires_at')->nullable()->index('reservation_expires_at');
            $table->timestamp('delivered_at')->nullable();
            $table->string('status', 32)->default('active')->index('reservation_status');
            $table->float('tax_rate', 10, 0)->nullable()->default(0);
            $table->float('TaxNet', 10, 0)->nullable()->default(0);
            $table->float('discount', 10, 0)->nullable()->default(0);
            $table->float('shipping', 10, 0)->nullable()->default(0);
            $table->float('GrandTotal', 10, 0)->default(0);
            $table->float('deposit_amount', 10, 0)->default(0);
            $table->string('deposit_reglement', 192)->nullable();
            $table->float('remaining_amount', 10, 0)->default(0);
            $table->integer('sale_id')->nullable()->index('reservation_sale_id');
            $table->text('notes')->nullable();
            $table->timestamps(6);
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('reservations');
    }
}
