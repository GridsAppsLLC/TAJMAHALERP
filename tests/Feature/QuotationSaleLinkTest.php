<?php

namespace Tests\Feature;

use App\Models\Quotation;
use App\Models\Sale;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class QuotationSaleLinkTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('quotations', function (Blueprint $table) {
            $table->increments('id');
            $table->string('Ref');
            $table->string('statut');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sales', function (Blueprint $table) {
            $table->increments('id');
            $table->string('Ref');
            $table->integer('quotation_id')->nullable()->unique();
            $table->timestamps();
        });
    }

    public function test_sale_keeps_the_source_quotation_reference()
    {
        $quotation = Quotation::create(['Ref' => 'QT-1', 'statut' => 'complete']);
        $sale = Sale::create(['Ref' => 'SL-1', 'quotation_id' => $quotation->id]);

        $this->assertSame($quotation->id, $sale->fresh()->quotation_id);
        $this->assertSame($quotation->id, $sale->quotation->id);
        $this->assertSame($sale->id, $quotation->convertedSale->id);
    }

    public function test_duplicate_sales_for_one_quotation_are_rejected_by_the_database()
    {
        $quotation = Quotation::create(['Ref' => 'QT-2', 'statut' => 'complete']);
        Sale::create(['Ref' => 'SL-1', 'quotation_id' => $quotation->id]);

        $this->expectException(QueryException::class);
        Sale::create(['Ref' => 'SL-2', 'quotation_id' => $quotation->id]);
    }

    public function test_normal_sales_without_quotations_are_still_allowed()
    {
        Sale::create(['Ref' => 'SL-1']);
        Sale::create(['Ref' => 'SL-2']);

        $this->assertSame(2, DB::table('sales')->whereNull('quotation_id')->count());
    }
}
