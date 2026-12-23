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
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Catalog tests require isolated in-memory SQLite.');
        }
        config(['taj_catalog.enabled' => false]);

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

    private function enableTajCatalog()
    {
        config(['taj_catalog.enabled' => true]);
        foreach (glob(database_path('migrations/taj_catalog/*.php')) as $file) {
            require_once $file;
        }
        foreach ([new \CreateTajCatalogTables, new \CreateTajCatalogFields, new \AddTajCatalogManagement] as $migration) {
            $migration->up();
        }
    }

    private function optionId($en)
    {
        return (int) DB::table('taj_catalog_options')->where('en', $en)->value('id');
    }


    public function test_taj_catalog_audit_is_read_only_and_reports_real_media_and_unverified_name_hints()
    {
        $this->enableTajCatalog();
        \Illuminate\Support\Facades\Storage::fake('local');
        \Illuminate\Support\Facades\Storage::disk('local')->put('taj-store-settings.json', json_encode(['hidden_ids'=>'5']));
        $prefix = 'taj-audit-test-'.bin2hex(random_bytes(8));
        $good = $prefix.'.png';
        $bad = $prefix.'.jpg';
        $missing = $prefix.'-missing.jpg';
        $imageRoot = public_path('images/products');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aY1sAAAAASUVORK5CYII=');
        file_put_contents($imageRoot.DIRECTORY_SEPARATOR.$good,$png);
        file_put_contents($imageRoot.DIRECTORY_SEPARATOR.$bad,'not an image');
        try {
            DB::table('products')->where('id',1)->update(['name'=>'شال مودال قطن','image'=>"$good,$missing,$bad,../other.jpg"]);
            DB::table('products')->where('id',2)->update(['image'=>'no-image.png']);
            DB::table('products')->insert(['id'=>5,'code'=>'P5','name'=>'hidden by configuration','price'=>1,'category_id'=>1,'is_active'=>1]);
            $collection = $this->optionId('Sale');
            DB::table('taj_product_options')->insert(['product_id'=>1,'option_id'=>$collection]);
            $beforeProducts = DB::table('products')->orderBy('id')->get()->toArray();
            $beforeLinks = DB::table('taj_product_options')->get()->toArray();
            $exit = \Illuminate\Support\Facades\Artisan::call('taj:catalog-audit',['--details'=>true]);
            $this->assertSame(0,$exit);
            $rows = array_map(function ($line) { return json_decode($line,true,512,JSON_THROW_ON_ERROR); },
                preg_split('/\r?\n/',trim(\Illuminate\Support\Facades\Artisan::output())));
            $summary = collect($rows)->firstWhere('type','summary');
            $this->assertTrue($summary['read_only']);
            $this->assertSame(2,$summary['visible_products']);
            $this->assertSame(2,$summary['without_attributes']);
            $this->assertSame(1,$summary['without_attributes_with_name_hints']);
            $this->assertSame(1,$summary['without_attributes_without_name_hints']);
            $this->assertSame(1,$summary['partially_usable_images']);
            $this->assertSame(1,$summary['without_registered_image']);
            $this->assertSame(1,$summary['missing_file_references']);
            $this->assertSame(2,$summary['unusable_file_references']);
            $product = collect($rows)->firstWhere('id',1);
            $hints = collect($product['name_hints_not_verified'])->keyBy('label');
            $this->assertSame($this->optionId('Cotton'),$hints['Cotton']['existing_option_id']);
            $this->assertNull($hints['Modal']['existing_option_id']);
            $this->assertSame(['usable_header','missing','unusable','unusable'],array_column($product['files'],'state'));
            $this->assertEquals($beforeProducts,DB::table('products')->orderBy('id')->get()->toArray());
            $this->assertEquals($beforeLinks,DB::table('taj_product_options')->get()->toArray());
            $this->assertSame($png,file_get_contents($imageRoot.DIRECTORY_SEPARATOR.$good));
            DB::table('taj_product_options')->insert(['product_id'=>1,'option_id'=>$this->optionId('Cotton')]);
            $this->assertSame(0,\Illuminate\Support\Facades\Artisan::call('taj:catalog-audit'));
            $updated = json_decode(trim(\Illuminate\Support\Facades\Artisan::output()),true,512,JSON_THROW_ON_ERROR);
            $this->assertSame(1,$updated['with_attributes']);
            $this->assertSame(1,$updated['without_attributes']);
        } finally {
            @unlink($imageRoot.DIRECTORY_SEPARATOR.$good);
            @unlink($imageRoot.DIRECTORY_SEPARATOR.$bad);
        }
    }

    public function test_taj_catalog_audit_distinguishes_uninstalled_metadata_tables_from_missing_attributes()
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $this->assertSame(0,\Illuminate\Support\Facades\Artisan::call('taj:catalog-audit'));
        $summary = json_decode(trim(\Illuminate\Support\Facades\Artisan::output()),true,512,JSON_THROW_ON_ERROR);
        $this->assertFalse($summary['metadata_tables_available']);
        $this->assertNull($summary['without_attributes']);
        $this->assertSame(2,$summary['visible_products']);
    }

    public function test_taj_catalog_combines_same_field_with_or_and_different_fields_with_and()
    {
        $this->enableTajCatalog();
        $cotton = $this->optionId('Cotton');
        $linen = $this->optionId('Linen');
        $summer = $this->optionId('Summer');

        DB::table('taj_product_options')->insert([
            ['product_id'=>1,'option_id'=>$cotton],
            ['product_id'=>1,'option_id'=>$summer],
            ['product_id'=>2,'option_id'=>$linen],
        ]);
        $this->getJson("/api/v1/products?catalog_options=$cotton,$linen")
            ->assertStatus(200)->assertJsonPath('meta.total',2);
        $this->getJson("/api/v1/products?catalog_options=$cotton,$linen,$summer")
            ->assertStatus(200)->assertJsonPath('meta.total',1)->assertJsonPath('data.0.id',1);
        $this->getJson('/api/v1/products?catalog_options=999999')
            ->assertStatus(422);
    }

    public function test_taj_collection_price_uses_final_price_and_stable_rule()
    {
        $this->enableTajCatalog();
        $under50 = $this->optionId('Under 50 ILS');
        DB::table('taj_catalog_options')->where('id',$under50)->update(['en'=>'Budget picks']);
        DB::table('products')->where('id',1)->update(['price'=>49,'TaxNet'=>10]);
        DB::table('products')->where('id',2)->update(['price'=>40,'TaxNet'=>10]);
        $this->getJson("/api/v1/products?catalog_options=$under50")
            ->assertStatus(200)->assertJsonPath('meta.total',1)->assertJsonPath('data.0.id',2);
    }

    public function test_taj_related_products_have_real_ids_names_and_prices()
    {
        $this->enableTajCatalog();
        $cotton = $this->optionId('Cotton');
        DB::table('taj_product_options')->insert([
            ['product_id'=>1,'option_id'=>$cotton],
            ['product_id'=>2,'option_id'=>$cotton],
        ]);
        DB::table('product_warehouse')->where('product_id',2)->whereNull('deleted_at')->update(['qte'=>5]);
        $response = $this->getJson('/api/v1/products/1')->assertStatus(200)
            ->assertJsonCount(1,'data.attributes')->assertJsonCount(1,'data.similar')
            ->assertJsonPath('data.similar.0.id',2)->assertJsonPath('data.similar.0.final_price',220);
        $this->assertNotEmpty($response->json('data.similar.0.name'));
        $this->assertStringNotContainsString('"cost"', $response->getContent());
    }

    public function test_taj_variants_exclude_reserved_and_held_inventory()
    {
        $this->enableTajCatalog();
        Schema::table('units', function (Blueprint $t) {
            $t->string('operator')->default('*');
            $t->double('operator_value')->default(1);
        });
        foreach (['reservations','employee_purchase_accounts'] as $parent) {
            Schema::create($parent, function (Blueprint $t) {
                $t->increments('id'); $t->integer('warehouse_id'); $t->string('status'); $t->softDeletes();
            });
        }
        foreach (['reservation_details'=>'reservation_id','employee_purchase_details'=>'employee_purchase_account_id'] as $line=>$fk) {
            Schema::create($line, function (Blueprint $t) use ($fk) {
                $t->increments('id'); $t->integer($fk); $t->integer('product_id');
                $t->integer('product_variant_id')->nullable(); $t->integer('sale_unit_id')->nullable();
                $t->double('quantity'); $t->string('status')->nullable(); $t->softDeletes();
            });
        }
        DB::table('units')->where('id',1)->update(['operator'=>'*','operator_value'=>2]);
        DB::table('reservations')->insert(['id'=>1,'warehouse_id'=>1,'status'=>\App\Models\Reservation::STATUS_ACTIVE]);
        DB::table('reservation_details')->insert(['reservation_id'=>1,'product_id'=>1,'product_variant_id'=>1,'sale_unit_id'=>1,'quantity'=>1]);
        DB::table('employee_purchase_accounts')->insert(['id'=>1,'warehouse_id'=>1,'status'=>\App\Models\EmployeePurchaseAccount::STATUS_OPEN]);
        DB::table('employee_purchase_details')->insert(['employee_purchase_account_id'=>1,'product_id'=>1,'product_variant_id'=>1,'quantity'=>1,'status'=>\App\Models\EmployeePurchaseDetail::STATUS_HELD]);
        $response=$this->getJson('/api/v1/products/1')->assertStatus(200);
        $this->assertEquals(2,$response->json('data.variants.0.stock'));
        $variant=DB::table('product_variants')->where('id',1)->value('name');
        $this->getJson('/api/v1/products?available_variant=1&size='.urlencode($variant))
            ->assertStatus(200)->assertJsonPath('meta.total',1);
        DB::table('reservations')->insert(['id'=>2,'warehouse_id'=>2,'status'=>\App\Models\Reservation::STATUS_ACTIVE]);
        DB::table('reservation_details')->insert(['reservation_id'=>2,'product_id'=>1,'product_variant_id'=>1,'sale_unit_id'=>1,'quantity'=>1]);
        $this->getJson('/api/v1/products?available_variant=1&size='.urlencode($variant))
            ->assertStatus(200)->assertJsonPath('meta.total',0);
        $this->assertEquals(5,DB::table('product_warehouse')->where('product_id',1)->sum('qte'));
    }

    public function test_taj_catalog_rejects_inactive_admin_and_regular_user()
    {
        $this->enableTajCatalog();
        $controller = app(\App\Http\Controllers\TajCatalogController::class);
        foreach ([['username'=>'admin','statut'=>0],['username'=>'cashier','statut'=>1]] as $values) {
            $user = new \App\Models\User;
            $user->forceFill($values)->setRelation('roles',collect());
            $request = \Illuminate\Http\Request::create('/store-management/catalog','POST',['action'=>'delete_option','id'=>1]);
            $request->setUserResolver(function () use ($user) { return $user; });
            try {
                $controller->save($request);
                $this->fail('Unauthorized catalog edit');
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                $this->assertEquals(403,$e->getStatusCode());
            }
        }
        $this->assertEquals(57,DB::table('taj_catalog_options')->count());
    }

    public function test_taj_admin_can_manage_fields_and_bulk_assign_without_partial_updates()
    {
        $this->enableTajCatalog();
        $admin = new \App\Models\User;
        $admin->forceFill(['id'=>123,'username'=>'admin','statut'=>1])->setRelation('roles',collect());
        $this->actingAs($admin);
        \Illuminate\Support\Facades\Gate::before(function ($user, $ability) {
            return $ability === 'update' ? true : null;
        });
        $this->get('/store-management/catalog')->assertStatus(200);
        $this->get('/store-management/catalog?tab=collection')->assertStatus(200);
        $this->get('/store-management/catalog?tab=bulk')->assertStatus(200);
        $this->post('/store-management/catalog-option',[
            'field'=>'fabric','option_ar'=>'Test fabric','option_en'=>'Test fabric',
        ])->assertStatus(302)->assertSessionHasNoErrors();
        $testOption = $this->optionId('Test fabric');
        $this->assertGreaterThan(0,$testOption);
        $this->post('/store-management/catalog',[
            'action'=>'field','field'=>'fabric','ar'=>'Fabric AR','en'=>'Fabric','categories'=>[1],
        ])->assertStatus(302)->assertSessionHasNoErrors();
        $this->post('/store-management/catalog',[
            'action'=>'bulk','mode'=>'add','products'=>[1,2],'options'=>[$testOption],
        ])->assertStatus(302)->assertSessionHasErrors('catalog_options');
        $this->assertEquals(0,DB::table('taj_product_options')->where('option_id',$testOption)->count());
        $this->post('/store-management/catalog',[
            'action'=>'bulk','mode'=>'add','products'=>[1],'options'=>[$testOption],
        ])->assertStatus(302);
        $this->assertEquals(1,DB::table('taj_product_options')->where('option_id',$testOption)->count());
        DB::table('taj_product_options')->insert(['product_id'=>2,'option_id'=>$this->optionId('Sale')]);
        $this->get('/store-management/catalog?tab=bulk&coverage=assigned')->assertStatus(200)
            ->assertViewHas('products', function ($page) {
                return $page->total() === 1 && $page->first()->id === 1 && (int)$page->first()->attribute_count === 1;
            });
        $this->get('/store-management/catalog?tab=bulk&coverage=missing')->assertStatus(200)
            ->assertViewHas('products', function ($page) {
                return $page->total() === 2 && $page->getCollection()->pluck('id')->contains(2);
            });
        $this->post('/store-management/catalog',[
            'action'=>'bulk','mode'=>'remove','products'=>[1],'options'=>[$testOption],
        ])->assertStatus(302);
        $this->assertEquals(0,DB::table('taj_product_options')->where('option_id',$testOption)->count());
    }

    public function test_taj_product_editor_validates_and_preserves_metadata_and_stock()
    {
        $this->enableTajCatalog();
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('reward_points_enabled')->default(true);
        });
        Schema::table('product_variants', function (Blueprint $table) {
            $table->string('code')->nullable();
        });
        Schema::create('warehouses', function (Blueprint $table) {
            $table->increments('id');
            $table->softDeletes();
        });
        Schema::create('product_upsale', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('product_id');
        });

        $user = new \App\Models\User;
        $user->forceFill(['id' => 123, 'username' => 'admin', 'statut' => 1]);
        \Illuminate\Support\Facades\Gate::before(function ($user, $ability) {
            return in_array($ability, ['create', 'update'], true) ? true : null;
        });
        $controller = app(\App\Http\Controllers\ProductsController::class);
        $request = function ($payload) use ($user) {
            $r = \Illuminate\Http\Request::create('/', 'POST', $payload);
            $r->setUserResolver(function ($guard = null) use ($user) { return $user; });
            return $r;
        };
        $cotton = $this->optionId('Cotton');
        $linen = $this->optionId('Linen');
        $this->assertGreaterThan(0, $cotton);
        $this->assertGreaterThan(0, $linen);
        $payload = [
            'code' => 'TAJ-EDITOR-TEST', 'name' => 'Taj editor test',
            'Type_barcode' => 'CODE128', 'price' => 50, 'cost' => 15,
            'category_id' => 1, 'sub_category_id' => 10,
            'unit_id' => 1, 'unit_sale_id' => 1, 'unit_purchase_id' => 1,
            'TaxNet' => 0, 'tax_method' => '1', 'stock_alert' => 0,
            'is_variant' => 'false', 'catalog_options' => json_encode([$cotton]),
        ];
        $bad = array_replace($payload, ['catalog_options' => '[999999]']);
        $this->assertSame(422, $controller->store($request($bad))->getStatusCode());
        $this->assertFalse(DB::table('products')->where('code', $payload['code'])->exists());
        $result = $controller->store($request($payload));
        $this->assertSame(200, $result->getStatusCode(), $result->getContent());
        $id = DB::table('products')->where('code', $payload['code'])->value('id');
        $selected = function () use ($id) {
            return DB::table('taj_product_options')->where('product_id', $id)->pluck('option_id')->map(function ($v) { return (int) $v; })->all();
        };
        $this->assertSame([$cotton], $selected());
        DB::table('product_warehouse')->insert(['product_id' => $id, 'warehouse_id' => 1, 'qte' => 7]);
        $bad = array_replace($payload, ['name' => 'Rejected edit', 'price' => 999, 'catalog_options' => '[999999]']);
        $this->assertSame(422, $controller->update($request($bad), $id)->getStatusCode());
        $this->assertSame($payload['name'], DB::table('products')->where('id', $id)->value('name'));
        $this->assertEquals(50, DB::table('products')->where('id', $id)->value('price'));
        $this->assertSame([$cotton], $selected());

        $result = $controller->update($request(array_replace($payload, ['catalog_options' => json_encode([$linen])])), $id);
        $this->assertSame(200, $result->getStatusCode(), $result->getContent());
        $this->assertSame([$linen], $selected());
        unset($payload['catalog_options']);
        $this->assertSame(200, $controller->update($request($payload), $id)->getStatusCode());
        $this->assertSame([$linen], $selected());
        $this->assertSame(200, $controller->update($request(array_replace($payload, ['catalog_options' => '[]'])), $id)->getStatusCode());
        $this->assertSame([], $selected());
        $this->assertEquals(7, DB::table('product_warehouse')->where('product_id', $id)->whereNull('deleted_at')->sum('qte'));
    }


    public function test_taj_bulk_review_filters_visible_products_and_specific_missing_attributes()
    {
        $this->enableTajCatalog();
        \Illuminate\Support\Facades\Storage::fake('local');
        \Illuminate\Support\Facades\Storage::disk('local')->put('taj-store-settings.json', json_encode(['hidden_ids'=>'2']));
        $admin = new \App\Models\User;
        $admin->forceFill(['id'=>123,'username'=>'admin','statut'=>1])->setRelation('roles',collect());
        $this->actingAs($admin);
        \Illuminate\Support\Facades\Gate::before(function ($user, $ability) {
            return $ability === 'update' ? true : null;
        });
        $cotton = $this->optionId('Cotton');
        DB::table('taj_product_options')->insert([
            ['product_id'=>1,'option_id'=>$cotton],
            ['product_id'=>2,'option_id'=>$this->optionId('Sale')],
        ]);
        $this->get('/store-management/catalog?tab=bulk&visibility=visible&coverage=assigned')
            ->assertStatus(200)->assertViewHas('visibleTotal',1)->assertViewHas('visibleAssigned',1)
            ->assertViewHas('products',function ($page) { return $page->total()===1 && $page->first()->id===1; })
            ->assertViewHas('assignedOptions', function ($rows) { return $rows->get(1)->first()->field==='fabric'; });
        $this->get('/store-management/catalog?tab=bulk&visibility=visible&coverage=missing&attribute=season')
            ->assertStatus(200)->assertViewHas('products',function ($page) { return $page->total()===1 && $page->first()->id===1; });
        $this->get('/store-management/catalog?tab=bulk&visibility=visible&coverage=missing&attribute=fabric')
            ->assertStatus(200)->assertViewHas('products',function ($page) { return $page->total()===0; });
        $this->get('/store-management/catalog?tab=bulk&visibility=visible&media=with')
            ->assertStatus(200)->assertViewHas('products',function ($page) {
                return $page->total()===1 && $page->first()->id===1;
            });
        $this->get('/store-management/catalog?tab=bulk&visibility=visible&media=without')
            ->assertStatus(200)->assertViewHas('products',function ($page) { return $page->total()===0; });
        $this->get('/store-management/catalog?tab=bulk&visibility=hidden&media=without')
            ->assertStatus(200)->assertViewHas('products',function ($page) { return $page->total()===2; });
        $this->get('/store-management/catalog?tab=bulk&visibility=hidden&coverage=missing')
            ->assertStatus(200)->assertViewHas('products',function ($page) {
                return $page->total()===2 && $page->getCollection()->pluck('id')->sort()->values()->all()===[2,3];
            });
        $this->get('/store-management/catalog?tab=bulk&visibility=visible&coverage=missing&attribute=collection')
            ->assertStatus(302)->assertSessionHasErrors('attribute');
    }


    public function test_taj_catalog_pos_embed_keeps_links_inside_and_blocks_unauthorized_access()
    {
        $this->enableTajCatalog();
        $admin = new \App\Models\User;
        $admin->forceFill(['id'=>123,'username'=>'admin','statut'=>1])->setRelation('roles',collect());
        $this->actingAs($admin);
        \Illuminate\Support\Facades\Gate::before(function ($user, $ability) {
            return $ability === 'update' ? true : null;
        });
        $this->get('/store-management/catalog?embed=pos')
            ->assertStatus(200)
            ->assertHeader('X-Frame-Options','SAMEORIGIN')
            ->assertHeader('Content-Security-Policy',"frame-ancestors 'self'")
            ->assertSee('class="pos-embedded"',false)
            ->assertSee('data-taj-catalog',false)
            ->assertSee('embed=pos&amp;lang=ar&amp;tab=collection',false);
        $this->get('/store-management/catalog?embed=pos&tab=bulk')
            ->assertStatus(200)->assertSee('name="embed" value="pos"',false)
            ->assertSee('target="_top"',false)
            ->assertSee('embed=pos&amp;lang=ar&amp;tab=bulk&amp;visibility=visible&amp;coverage=missing',false);
        $this->get('/store-management/catalog?tab=bulk')
            ->assertStatus(200)->assertDontSee('name="embed" value="pos"',false)
            ->assertDontSee('target="_top"',false);
        $cashier = new \App\Models\User;
        $cashier->forceFill(['id'=>124,'username'=>'cashier','statut'=>1])->setRelation('roles',collect());
        $this->actingAs($cashier);
        $this->get('/store-management/catalog?embed=pos')->assertStatus(403);
        $this->actingAs($admin);
        config(['taj_catalog.enabled'=>false]);
        $this->get('/store-management/catalog?embed=pos')->assertStatus(404);
    }


    public function test_taj_catalog_manager_and_editor_translate_arabic_and_english()
    {
        $this->enableTajCatalog();
        $admin = new \App\Models\User;
        $admin->forceFill(['id'=>123,'username'=>'admin','statut'=>1])->setRelation('roles',collect());
        $this->actingAs($admin);
        \Illuminate\Support\Facades\Gate::before(function ($user, $ability) {
            return $ability === 'update' ? true : null;
        });
        $cotton = $this->optionId('Cotton');
        DB::table('taj_product_options')->insert(['product_id'=>1,'option_id'=>$cotton]);

        $this->get('/store-management/catalog?embed=pos&lang=en')
            ->assertStatus(200)->assertSee('<html dir="ltr" lang="en">',false)
            ->assertSee('Attributes')->assertSee('Collections')->assertSee('Bulk editing')
            ->assertSee('Add attribute or option')->assertSee('Fabric')
            ->assertSee('name="lang" value="en"',false);
        $this->get('/store-management/catalog?embed=pos&lang=ar')
            ->assertStatus(200)->assertSee('<html dir="rtl" lang="ar">',false)
            ->assertSee('الخصائص')->assertSee('المجموعات')->assertSee('تعديل جماعي')
            ->assertSee('إضافة خاصية أو خيار')->assertSee('الخامة');
        $this->get('/store-management/catalog?embed=pos&lang=en&tab=collection')
            ->assertStatus(200)->assertSee('Sort order')->assertSee('Save')->assertSee('Automatic');
        $this->get('/store-management/catalog?embed=pos&lang=ar&tab=collection')
            ->assertStatus(200)->assertSee('الترتيب')->assertSee('حفظ')->assertSee('تلقائية');
        $this->get('/store-management/catalog?embed=pos&lang=en&tab=bulk&visibility=visible&coverage=assigned')
            ->assertStatus(200)->assertSee('Product name or code')->assertSee('Clear filters')
            ->assertSee('Fabric: Cotton')->assertSee('Products: :products',false);
        $this->get('/store-management/catalog?embed=pos&lang=ar&tab=bulk&visibility=visible&coverage=assigned')
            ->assertStatus(200)->assertSee('اسم المنتج أو الكود')->assertSee('مسح الفلاتر')
            ->assertSee('الخامة: قطن');

        $this->post('/store-management/catalog-option',['lang'=>'en','field'=>'fabric','option_ar'=>'Duplicate','option_en'=>'Cotton'])
            ->assertStatus(302)->assertSessionHasErrors(['option_ar'=>'This option already exists']);
        $this->post('/store-management/catalog-option',['lang'=>'ar','field'=>'fabric','option_ar'=>'Duplicate','option_en'=>'Cotton'])
            ->assertStatus(302)->assertSessionHasErrors(['option_ar'=>'هذا الخيار موجود مسبقاً']);

        foreach (['en'=>'Unknown or duplicate option','ar'=>'خيار غير معروف أو مكرر'] as $language=>$message) {
            $request = \Illuminate\Http\Request::create('/','POST',['catalog_locale'=>$language,'catalog_options'=>'[999999]']);
            try {
                \App\Services\TajCatalog::selectionFor($request, null, 1);
                $this->fail('Invalid choice accepted');
            } catch (\Illuminate\Validation\ValidationException $e) {
                $this->assertSame($message, $e->errors()['catalog_options'][0]);
            }
        }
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
