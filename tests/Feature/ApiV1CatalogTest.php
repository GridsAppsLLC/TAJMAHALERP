<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ApiV1CatalogTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['api_v1.rate_limits.public' => 1000]);
        config(['services.bunny.pull_zone_host' => 'vz-test.b-cdn.net']);

        foreach (['product_reels', 'product_warehouse', 'product_variants', 'products', 'sub_sub_categories', 'sub_categories', 'categories', 'brands', 'units'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('categories', function (Blueprint $table) {
            $table->increments('id');
            $table->string('code');
            $table->string('name');
            $table->string('parent_id')->default('0');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('sub_categories', function (Blueprint $table) {
            $table->increments('id');
            $table->string('code');
            $table->string('name');
            $table->integer('category_id');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('sub_sub_categories', function (Blueprint $table) {
            $table->increments('id');
            $table->string('code');
            $table->string('name');
            $table->integer('sub_category_id');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('brands', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('units', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('ShortName');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('products', function (Blueprint $table) {
            $table->increments('id');
            $table->string('code');
            $table->string('Type_barcode')->default('CODE128');
            $table->string('name');
            $table->double('cost')->default(0);
            $table->double('price');
            $table->integer('category_id');
            $table->integer('sub_category_id')->default(0);
            $table->integer('sub_sub_category_id')->nullable();
            $table->integer('brand_id')->nullable();
            $table->integer('unit_id')->nullable();
            $table->integer('unit_sale_id')->nullable();
            $table->integer('unit_purchase_id')->nullable();
            $table->double('TaxNet')->default(0);
            $table->string('tax_method')->default('1');
            $table->text('image')->nullable();
            $table->text('note')->nullable();
            $table->double('stock_alert')->default(0);
            $table->boolean('is_variant')->default(0);
            $table->boolean('is_active')->nullable()->default(1);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('product_variants', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('product_id');
            $table->string('name')->nullable();
            $table->string('color')->nullable();
            $table->decimal('qty', 8, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('product_reels', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('product_id');
            $table->string('bunny_video_id');
            $table->string('title')->nullable();
            $table->boolean('is_active')->default(1);
            $table->integer('sort_order')->default(0);
            $table->integer('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('product_warehouse', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('product_id');
            $table->integer('warehouse_id');
            $table->integer('product_variant_id')->nullable();
            $table->double('qte');
            $table->timestamps();
            $table->softDeletes();
        });

        DB::table('categories')->insert([
            ['id' => 1, 'code' => 'c1', 'name' => 'ملابس', 'deleted_at' => null],
            ['id' => 2, 'code' => 'c2', 'name' => 'عطور', 'deleted_at' => null],
            ['id' => 3, 'code' => 'c3', 'name' => 'قديم', 'deleted_at' => now()],
        ]);
        DB::table('sub_categories')->insert(['id' => 10, 'code' => 's', 'name' => 'بلايز', 'category_id' => 1]);
        DB::table('sub_sub_categories')->insert(['id' => 100, 'code' => 'ss', 'name' => 'قطن', 'sub_category_id' => 10]);
        DB::table('brands')->insert(['id' => 1, 'name' => 'تاج']);
        DB::table('units')->insert(['id' => 1, 'name' => 'قطعة', 'ShortName' => 'pc']);

        DB::table('products')->insert([
            ['id' => 1, 'code' => 'P1', 'name' => 'بلوزة قطن', 'cost' => 30, 'price' => 100, 'category_id' => 1, 'sub_category_id' => 10, 'sub_sub_category_id' => 100,
                'brand_id' => 1, 'unit_sale_id' => 1, 'TaxNet' => 0, 'tax_method' => '1', 'image' => 'a b.jpg,b.jpg', 'is_variant' => 1, 'is_active' => 1, 'deleted_at' => null],
            ['id' => 2, 'code' => 'P2', 'name' => 'عطر ورد', 'cost' => 50, 'price' => 200, 'category_id' => 2, 'sub_category_id' => 0, 'sub_sub_category_id' => null,
                'brand_id' => null, 'unit_sale_id' => 1, 'TaxNet' => 10, 'tax_method' => '1', 'image' => 'no-image.png', 'is_variant' => 0, 'is_active' => null, 'deleted_at' => null],
            ['id' => 3, 'code' => 'P3', 'name' => 'مخفي', 'cost' => 1, 'price' => 5, 'category_id' => 1, 'sub_category_id' => 10, 'sub_sub_category_id' => null,
                'brand_id' => null, 'unit_sale_id' => 1, 'TaxNet' => 0, 'tax_method' => '1', 'image' => null, 'is_variant' => 0, 'is_active' => 0, 'deleted_at' => null],
            ['id' => 4, 'code' => 'P4', 'name' => 'محذوف', 'cost' => 1, 'price' => 5, 'category_id' => 1, 'sub_category_id' => 10, 'sub_sub_category_id' => null,
                'brand_id' => null, 'unit_sale_id' => 1, 'TaxNet' => 0, 'tax_method' => '1', 'image' => null, 'is_variant' => 0, 'is_active' => 1, 'deleted_at' => now()],
        ]);
        DB::table('product_variants')->insert([
            ['id' => 1, 'product_id' => 1, 'name' => 'أحمر-M', 'color' => '#f00'],
            ['id' => 2, 'product_id' => 1, 'name' => 'أحمر-L', 'color' => '#f00'],
        ]);
        DB::table('product_warehouse')->insert([
            ['product_id' => 1, 'warehouse_id' => 1, 'product_variant_id' => 1, 'qte' => 3, 'deleted_at' => null],
            ['product_id' => 1, 'warehouse_id' => 2, 'product_variant_id' => 1, 'qte' => 2, 'deleted_at' => null],
            ['product_id' => 1, 'warehouse_id' => 1, 'product_variant_id' => 2, 'qte' => 0, 'deleted_at' => null],
            ['product_id' => 2, 'warehouse_id' => 1, 'product_variant_id' => null, 'qte' => 0, 'deleted_at' => null],
            ['product_id' => 2, 'warehouse_id' => 2, 'product_variant_id' => null, 'qte' => 9, 'deleted_at' => now()],
        ]);
    }

    public function test_categories_tree_with_visible_product_counts()
    {
        $response = $this->getJson('/api/v1/categories')->assertStatus(200);

        $data = $response->json('data');
        $this->assertCount(2, $data);
        $clothes = collect($data)->firstWhere('id', 1);
        $this->assertSame(1, $clothes['products_count']);
        $this->assertSame(10, $clothes['sub_categories'][0]['id']);
        $this->assertSame(1, $clothes['sub_categories'][0]['products_count']);
        $this->assertSame(100, $clothes['sub_categories'][0]['sub_sub_categories'][0]['id']);
    }

    public function test_products_list_hides_inactive_and_deleted_and_never_exposes_cost()
    {
        $response = $this->getJson('/api/v1/products')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.has_more', false);

        $this->assertSame([2, 1], array_column($response->json('data'), 'id'));
        $this->assertStringNotContainsString('cost', $response->getContent());
        $this->assertStringNotContainsString('note', $response->getContent());
    }

    public function test_product_prices_stock_and_images()
    {
        $products = collect($this->getJson('/api/v1/products')->json('data'))->keyBy('id');

        $this->assertEquals(100, $products[1]['final_price']);
        $this->assertEquals(5, $products[1]['stock']);
        $this->assertTrue($products[1]['in_stock']);
        $this->assertStringEndsWith('/images/products/a%20b.jpg', $products[1]['image']);
        $this->assertSame('ILS', $products[1]['currency']);

        // 10% exclusive tax is added; soft-deleted warehouse rows don't count as stock.
        $this->assertEquals(200, $products[2]['price']);
        $this->assertEquals(220, $products[2]['final_price']);
        $this->assertFalse($products[2]['in_stock']);
        $this->assertNull($products[2]['image']);
    }

    public function test_products_filters_search_sort_and_pagination()
    {
        $this->getJson('/api/v1/products?category_id=2')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', 2);
        $this->getJson('/api/v1/products?sub_sub_category_id=100')->assertJsonPath('data.0.id', 1);
        $this->getJson('/api/v1/products?search=' . urlencode('ورد'))->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', 2);
        $this->getJson('/api/v1/products?in_stock=1')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', 1);
        $this->getJson('/api/v1/products?max_price=150')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/products?sort=price_asc')->assertJsonPath('data.0.id', 1);

        $this->getJson('/api/v1/products?per_page=1&page=1')
            ->assertJsonPath('meta.has_more', true)
            ->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/products?per_page=1&page=2')
            ->assertJsonPath('meta.has_more', false)
            ->assertJsonPath('data.0.id', 1);
    }

    public function test_invalid_filters_are_rejected()
    {
        $this->getJson('/api/v1/products?per_page=500')
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'validation_failed');
        $this->getJson('/api/v1/products?sort=cost')->assertStatus(422);
    }

    public function test_product_detail_with_variants()
    {
        $this->getJson('/api/v1/products/1')
            ->assertStatus(200)
            ->assertJsonPath('data.brand.name', 'تاج')
            ->assertJsonPath('data.unit', 'pc')
            ->assertJsonCount(2, 'data.images')
            ->assertJsonPath('data.variants.0.name', 'أحمر-M')
            ->assertJsonPath('data.variants.0.stock', 5)
            ->assertJsonPath('data.variants.1.in_stock', false);
    }

    public function test_hidden_or_missing_product_is_404()
    {
        $this->getJson('/api/v1/products/3')->assertStatus(404)->assertJsonPath('error.code', 'not_found');
        $this->getJson('/api/v1/products/4')->assertStatus(404);
        $this->getJson('/api/v1/products/999')->assertStatus(404);
    }

    public function test_prices_endpoint_for_cart_refresh()
    {
        $response = $this->getJson('/api/v1/prices?ids=1,2,3,abc,2')->assertStatus(200);

        $data = collect($response->json('data'))->keyBy('id');
        $this->assertSame([1, 2], $data->keys()->sort()->values()->all());
        $this->assertEquals(220, $data[2]['final_price']);

        $this->getJson('/api/v1/prices')->assertStatus(422);
    }

    public function test_reels_feed_carries_product_price_stock_and_sizes()
    {
        $this->insertReels();

        $response = $this->getJson('/api/v1/products/reels')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.has_more', false);

        $reels = $response->json('data');
        // sort_order first: the perfume reel (0) before the blouse reel (5).
        $this->assertSame([2, 1], array_column($reels, 'id'));

        $this->assertSame('https://vz-test.b-cdn.net/bbbbbbbb-0000-0000-0000-000000000002/play_480p.mp4', $reels[0]['video_url']);
        $this->assertSame('https://vz-test.b-cdn.net/bbbbbbbb-0000-0000-0000-000000000002/thumbnail.jpg', $reels[0]['thumbnail_url']);
        $this->assertSame('عرض العطر', $reels[0]['title']);
        $this->assertEquals(220, $reels[0]['product']['final_price']);

        // No custom title: falls back to the product name. Sizes come from the product.
        $this->assertSame('بلوزة قطن', $reels[1]['title']);
        $this->assertSame(['أحمر-M', 'أحمر-L'], array_column($reels[1]['product']['variants'], 'name'));
        $this->assertSame([true, false], array_column($reels[1]['product']['variants'], 'in_stock'));
        $this->assertStringNotContainsString('cost', $response->getContent());
    }

    public function test_reels_of_hidden_products_or_hidden_reels_are_left_out()
    {
        $this->insertReels();

        $ids = array_column($this->getJson('/api/v1/products/reels')->json('data'), 'id');

        $this->assertNotContains(3, $ids); // reel switched off in the dashboard
        $this->assertNotContains(4, $ids); // product deactivated
        $this->assertNotContains(5, $ids); // reel deleted
    }

    public function test_products_expose_their_first_reel_for_video_first_display()
    {
        $this->insertReels();

        $products = collect($this->getJson('/api/v1/products')->json('data'))->keyBy('id');
        $this->assertSame(1, $products[1]['reel']['id']);
        $this->assertSame(2, $products[2]['reel']['id']);

        $this->getJson('/api/v1/products/1')->assertJsonCount(1, 'data.reels');
    }

    public function test_spec_path_aliases()
    {
        $this->getJson('/api/v1/products/categories')->assertStatus(200)->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/products/search?search=' . urlencode('ورد'))->assertJsonPath('data.0.id', 2);
    }

    private function insertReels()
    {
        $guid = function ($n) {
            return 'bbbbbbbb-0000-0000-0000-00000000000' . $n;
        };
        DB::table('product_reels')->insert([
            ['id' => 1, 'product_id' => 1, 'bunny_video_id' => $guid(1), 'title' => null, 'is_active' => 1, 'sort_order' => 5, 'deleted_at' => null],
            ['id' => 2, 'product_id' => 2, 'bunny_video_id' => $guid(2), 'title' => 'عرض العطر', 'is_active' => 1, 'sort_order' => 0, 'deleted_at' => null],
            ['id' => 3, 'product_id' => 1, 'bunny_video_id' => $guid(3), 'title' => null, 'is_active' => 0, 'sort_order' => 0, 'deleted_at' => null],
            ['id' => 4, 'product_id' => 3, 'bunny_video_id' => $guid(4), 'title' => null, 'is_active' => 1, 'sort_order' => 0, 'deleted_at' => null],
            ['id' => 5, 'product_id' => 2, 'bunny_video_id' => $guid(5), 'title' => null, 'is_active' => 1, 'sort_order' => 0, 'deleted_at' => now()],
        ]);
    }
}
