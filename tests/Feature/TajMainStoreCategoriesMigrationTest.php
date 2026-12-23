<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TajMainStoreCategoriesMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Category migration tests require isolated in-memory SQLite.');
        }

        require_once database_path('migrations/taj_catalog/2026_12_23_000004_add_taj_main_store_categories.php');
        foreach (['categories', 'products', 'sales', 'clients', 'product_warehouse'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::create('categories', function (Blueprint $table) {
            $table->increments('id');
            $table->string('code', 192);
            $table->string('name', 192);
            $table->string('parent_id')->default('0');
            $table->timestamps();
            $table->softDeletes();
        });
        DB::table('categories')->insert(['id'=>9001, 'code'=>'ERP', 'name'=>'Existing clothing', 'parent_id'=>'0']);
        foreach (['products', 'sales', 'clients', 'product_warehouse'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->increments('id');
                $table->integer('category_id');
                $table->string('sentinel');
            });
            DB::table($tableName)->insert(['id'=>7, 'category_id'=>9001, 'sentinel'=>'unchanged']);
        }
    }

    public function test_adds_missing_categories_once_without_modifying_erp_data()
    {
        $migration = new \AddTajMainStoreCategories;
        $before = [];
        foreach (['products', 'sales', 'clients', 'product_warehouse'] as $table) {
            $before[$table] = DB::table($table)->get()->toJson();
        }

        $migration->up();
        $this->assertSame(26, DB::table('categories')->count());
        $this->assertSame(25, DB::table('categories')->where('code', 'like', 'TJC%')->whereNull('deleted_at')->where('parent_id', '0')->count());
        $this->assertDatabaseHas('categories', ['code'=>'TJC01', 'name'=>'البلايز']);
        $this->assertDatabaseHas('categories', ['code'=>'TJC25', 'name'=>'الأحذية']);
        $this->assertDatabaseHas('categories', ['id'=>9001,'code'=>'ERP','name'=>'Existing clothing']);
        $this->assertGreaterThan(9001, DB::table('categories')->where('code','TJC01')->value('id'));

        $after = DB::table('categories')->orderBy('id')->get()->toJson();
        $migration->up();
        $this->assertSame($after, DB::table('categories')->orderBy('id')->get()->toJson());

        $migration->down();
        $this->assertSame($after, DB::table('categories')->orderBy('id')->get()->toJson());
        foreach ($before as $table => $rows) {
            $this->assertSame($rows, DB::table($table)->get()->toJson());
        }
    }

    public function test_does_not_duplicate_reactivate_or_overwrite_existing_categories()
    {
        DB::table('categories')->insert([
            ['id'=>9002, 'code'=>'TJC01','name'=>'Existing unrelated category','parent_id'=>'0','deleted_at'=>null],
            ['id'=>9003, 'code'=>'STAFF-SHIRTS','name'=>'القمصان','parent_id'=>'0','deleted_at'=>null],
            ['id'=>9004, 'code'=>'TJC03','name'=>'البنطلونات','parent_id'=>'0','deleted_at'=>'2025-01-01 00:00:00'],
            ['id'=>9005, 'code'=>'STAFF-DRESSES','name'=>'الفساتين','parent_id'=>'9001','deleted_at'=>null],
        ]);
        $before = DB::table('categories')->orderBy('id')->get()->toJson();
        $migration = new \AddTajMainStoreCategories;
        $migration->up();

        $this->assertSame(26, DB::table('categories')->count());
        $this->assertSame($before, DB::table('categories')->where('id','<=',9005)->orderBy('id')->get()->toJson());
        $this->assertSame(1, DB::table('categories')->where('name','القمصان')->count());
        $this->assertSame(0, DB::table('categories')->where('code','TJC02')->count());
        $this->assertSame(0, DB::table('categories')->where('code','TJC04')->count());
        $this->assertDatabaseHas('categories',['id'=>9004,'deleted_at'=>'2025-01-01 00:00:00']);
        $this->assertDatabaseHas('categories',['code'=>'TJC05','name'=>'التنانير','parent_id'=>'0']);

        $after = DB::table('categories')->orderBy('id')->get()->toJson();
        $migration->up();
        $this->assertSame($after, DB::table('categories')->orderBy('id')->get()->toJson());
    }
}
