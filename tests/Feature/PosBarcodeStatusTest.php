<?php

namespace Tests\Feature;

use App\Http\Controllers\PosController;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PosBarcodeStatusTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['product_warehouse', 'product_variants', 'products'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('products', function (Blueprint $table) {
            $table->increments('id');
            $table->string('code');
            $table->string('name');
            $table->softDeletes();
        });
        Schema::create('product_variants', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('product_id');
            $table->string('name');
            $table->string('code')->nullable();
            $table->softDeletes();
        });
        Schema::create('product_warehouse', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('product_id');
            $table->integer('warehouse_id');
            $table->integer('product_variant_id')->nullable();
            $table->decimal('qte', 10, 2)->default(0);
            $table->softDeletes();
        });

        foreach (['reservation_details', 'reservations', 'employee_purchase_details', 'employee_purchase_accounts', 'units'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::create('reservations', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('warehouse_id');
            $table->string('status');
            $table->softDeletes();
        });
        Schema::create('reservation_details', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('reservation_id');
            $table->integer('product_id');
            $table->integer('product_variant_id')->nullable();
            $table->integer('sale_unit_id')->nullable();
            $table->double('quantity');
        });
        Schema::create('employee_purchase_accounts', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('warehouse_id');
            $table->string('status');
            $table->softDeletes();
        });
        Schema::create('employee_purchase_details', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('employee_purchase_account_id');
            $table->integer('product_id');
            $table->integer('product_variant_id')->nullable();
            $table->integer('sale_unit_id')->nullable();
            $table->double('quantity');
            $table->string('status');
            $table->softDeletes();
        });
        Schema::create('units', function (Blueprint $table) {
            $table->increments('id');
            $table->string('operator');
            $table->double('operator_value');
        });

        DB::table('products')->insert(['id' => 1, 'code' => '111', 'name' => 'فستان']);
        DB::table('product_variants')->insert([
            ['id' => 5, 'product_id' => 1, 'name' => 'أحمر', 'code' => '11101'],
            ['id' => 6, 'product_id' => 1, 'name' => 'أزرق', 'code' => '11102'],
        ]);
        DB::table('product_warehouse')->insert([
            ['product_id' => 1, 'warehouse_id' => 1, 'product_variant_id' => 5, 'qte' => 0],
            ['product_id' => 1, 'warehouse_id' => 1, 'product_variant_id' => 6, 'qte' => 3],
        ]);

        Gate::before(function () {
            return true;
        });
    }

    private function status($code, $warehouseId = 1)
    {
        $request = Request::create('/api/pos/barcode-status', 'GET', ['code' => $code, 'warehouse_id' => $warehouseId]);
        $request->setUserResolver(function () {
            return new User();
        });

        return app(PosController::class)->BarcodeStatus($request)->getData(true);
    }

    public function test_unknown_barcode()
    {
        $this->assertSame('unknown', $this->status('999')['status']);
    }

    public function test_variant_without_stock_is_out_of_stock_and_named()
    {
        $result = $this->status('11101');

        $this->assertSame('out_of_stock', $result['status']);
        $this->assertSame('فستان', $result['name']);
    }

    public function test_variant_with_stock_is_available()
    {
        $this->assertSame('available', $this->status('11102')['status']);
    }

    public function test_main_barcode_counts_all_variants()
    {
        $this->assertSame('available', $this->status('111')['status']);
    }

    public function test_barcode_uses_stock_after_active_booking_and_employee_holds(): void
    {
        DB::table('units')->insert(['id' => 1, 'operator' => '*', 'operator_value' => 2]);
        DB::table('reservations')->insert([
            ['id' => 1, 'warehouse_id' => 1, 'status' => 'active'],
            ['id' => 2, 'warehouse_id' => 1, 'status' => 'expired'],
            ['id' => 3, 'warehouse_id' => 2, 'status' => 'active'],
        ]);
        foreach ([1, 2, 3] as $id) {
            DB::table('reservation_details')->insert(['reservation_id' => $id, 'product_id' => 1,
                'product_variant_id' => 6, 'sale_unit_id' => 1, 'quantity' => 1]);
        }
        $service = app(\App\Services\ReservationsService::class);
        $this->assertSame(2.0, $service->reservedBaseQuantitiesForWarehouse(1)['1:6']);
        $this->assertSame('available', $this->status('11102')['status']);
        DB::table('employee_purchase_accounts')->insert(['id' => 1, 'warehouse_id' => 1, 'status' => 'open']);
        DB::table('employee_purchase_details')->insert(['employee_purchase_account_id' => 1, 'product_id' => 1,
            'product_variant_id' => 6, 'sale_unit_id' => null, 'quantity' => 1, 'status' => 'held']);
        $this->assertSame(3.0, $service->reservedBaseQuantitiesForWarehouse(1, 1)['1:6']);
        $this->assertSame($service->reservedBaseQuantity(1, 1, 6), $service->reservedBaseQuantitiesForWarehouse(1)['1:6']);
        $this->assertSame('out_of_stock', $this->status('11102')['status']);
        $this->assertSame('out_of_stock', $this->status('111')['status']);
        DB::table('employee_purchase_details')->update(['status' => 'returned']);
        $this->assertSame('available', $this->status('11102')['status']);
    }

    public function test_stock_in_another_warehouse_does_not_count()
    {
        $this->assertSame('out_of_stock', $this->status('11102', 2)['status']);
    }
}
