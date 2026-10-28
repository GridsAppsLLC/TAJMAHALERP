<?php

namespace Tests\Feature;

use App\Http\Controllers\ProductsController;
use App\Services\ReservationsService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class VariantStockSplitTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('warehouses', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->timestamp('deleted_at')->nullable();
        });
        Schema::create('product_warehouse', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('product_id');
            $table->integer('warehouse_id');
            $table->integer('product_variant_id')->nullable();
            $table->double('qte')->default(0);
            $table->timestamps();
            $table->timestamp('deleted_at')->nullable();
        });

        DB::table('warehouses')->insert([['id' => 1, 'name' => 'Main'], ['id' => 2, 'name' => 'Second']]);
        DB::table('product_warehouse')->insert([
            ['product_id' => 7, 'warehouse_id' => 1, 'product_variant_id' => null, 'qte' => 10],
            ['product_id' => 7, 'warehouse_id' => 2, 'product_variant_id' => null, 'qte' => 0],
        ]);

        $this->reserved(0);
    }

    private function reserved($qty)
    {
        $reservations = $this->createMock(ReservationsService::class);
        $reservations->method('reservedBaseQuantity')->willReturn($qty);
        $this->app->instance(ReservationsService::class, $reservations);
    }

    private function distribute(array $split)
    {
        $request = Request::create('/', 'POST', ['variant_stock' => json_encode($split)]);
        $method = new \ReflectionMethod(ProductsController::class, 'distributeStockToVariants');
        $method->setAccessible(true);

        return $method->invoke(app(ProductsController::class), $request, 7, [['text' => 'أحمر-S'], ['text' => 'أحمر-M']]);
    }

    private function assertRejected(array $split)
    {
        try {
            $this->distribute($split);
            $this->fail('Expected the split to be rejected');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('variant_stock', $e->errors());
        }
    }

    public function test_split_matching_the_old_stock_is_accepted()
    {
        $this->assertEquals(
            ['أحمر-S' => [1 => 6.0], 'أحمر-M' => [1 => 4.0]],
            $this->distribute([['name' => 'أحمر-S', 'qty' => ['1' => '6']], ['name' => 'أحمر-M', 'qty' => ['1' => '4']]])
        );
    }

    public function test_split_that_does_not_add_up_is_rejected()
    {
        $this->assertRejected([['name' => 'أحمر-S', 'qty' => ['1' => '6']], ['name' => 'أحمر-M', 'qty' => ['1' => '3']]]);
    }

    public function test_missing_split_is_rejected()
    {
        $this->assertRejected([]);
    }

    public function test_negative_quantity_is_rejected()
    {
        $this->assertRejected([['name' => 'أحمر-S', 'qty' => ['1' => '12']], ['name' => 'أحمر-M', 'qty' => ['1' => '-2']]]);
    }

    public function test_quantity_for_an_unknown_variant_does_not_count()
    {
        $this->assertRejected([['name' => 'أزرق-S', 'qty' => ['1' => '10']]]);
    }

    public function test_reserved_stock_blocks_the_switch()
    {
        $this->reserved(1);

        $this->assertRejected([['name' => 'أحمر-S', 'qty' => ['1' => '10']]]);
    }

    public function test_product_without_stock_needs_no_split()
    {
        DB::table('product_warehouse')->update(['qte' => 0]);

        $this->assertSame([], $this->distribute([]));
    }
}
