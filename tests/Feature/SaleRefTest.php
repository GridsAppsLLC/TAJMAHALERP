<?php

namespace Tests\Feature;

use App\Http\Controllers\SalesController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SaleRefTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('sales', function (Blueprint $table) {
            $table->increments('id');
            $table->string('Ref');
        });
    }

    public function test_first_sale_ref_is_offline()
    {
        $this->assertMatchesRegularExpression('/^SL_\d{4}_1$/', app(SalesController::class)->getNumberOrder());
    }

    public function test_offline_sale_after_online_sale_keeps_sl_prefix()
    {
        DB::table('sales')->insert([
            ['Ref' => 'SL_1234_1'],
            ['Ref' => 'ONL_5678_2'],
        ]);

        $this->assertMatchesRegularExpression('/^SL_\d{4}_3$/', app(SalesController::class)->getNumberOrder());
    }
}
