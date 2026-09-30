<?php

namespace Tests\Feature;

use App\Http\Controllers\MobileReelController;
use App\Models\ProductReel;
use App\Models\User;
use App\Services\BunnyStreamService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * التحكم بالموبايل — الريلز:
 * الريل يربط فيديو من Bunny بمنتج موجود. السعر والكمية من المنتج فقط.
 * الرابط يُتحقق منه على Bunny قبل الحفظ، والحذف لا يلمس Bunny ولا المنتج.
 */
class MobileReelTest extends TestCase
{
    const GUID = '3f2a9c1e-5b7d-4e8f-9a0b-1c2d3e4f5a6b';
    const OTHER_GUID = '11111111-2222-3333-4444-555555555555';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.bunny.library_id' => '12345',
            'services.bunny.api_key' => 'test-key',
            'services.bunny.pull_zone_host' => 'vz-test.b-cdn.net',
        ]);

        foreach (['product_reels', 'product_warehouse', 'products', 'role_user', 'roles', 'users'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('username')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->boolean('statut')->default(1);
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('roles', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->string('label')->nullable();
            $table->timestamps();
        });
        Schema::create('role_user', function (Blueprint $table) {
            $table->integer('user_id');
            $table->integer('role_id');
        });
        Schema::create('products', function (Blueprint $table) {
            $table->increments('id');
            $table->string('code');
            $table->string('name');
            $table->double('cost')->default(0);
            $table->double('price');
            $table->text('image')->nullable();
            $table->boolean('is_active')->nullable()->default(1);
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

        DB::table('products')->insert([
            ['id' => 1, 'code' => 'P1', 'name' => 'بلوزة قطن', 'cost' => 30, 'price' => 89, 'image' => 'a.jpg', 'is_active' => 1, 'deleted_at' => null],
            ['id' => 2, 'code' => 'P2', 'name' => 'عطر ورد', 'cost' => 50, 'price' => 200, 'image' => null, 'is_active' => 1, 'deleted_at' => null],
            ['id' => 3, 'code' => 'P3', 'name' => 'محذوف', 'cost' => 1, 'price' => 5, 'image' => null, 'is_active' => 1, 'deleted_at' => now()],
        ]);
        DB::table('product_warehouse')->insert([
            ['product_id' => 1, 'warehouse_id' => 1, 'qte' => 7],
        ]);
    }

    public function test_parses_the_video_id_from_any_bunny_link()
    {
        $bunny = new BunnyStreamService();
        $guid = self::GUID;

        foreach ([
            $guid,
            "https://iframe.mediadelivery.net/play/12345/{$guid}",
            "https://iframe.mediadelivery.net/embed/12345/{$guid}?autoplay=true",
            "https://vz-abc.b-cdn.net/{$guid}/playlist.m3u8",
            "https://dash.bunny.net/stream/12345/library/videos?videoId=" . strtoupper($guid),
        ] as $link) {
            $this->assertSame($guid, $bunny->parseVideoId($link), $link);
        }

        $this->assertNull($bunny->parseVideoId('https://youtube.com/watch?v=abc'));
    }

    public function test_store_checks_bunny_then_links_video_to_product()
    {
        $this->fakeBunny(4);

        $id = $this->store(['video' => 'https://iframe.mediadelivery.net/play/12345/' . self::GUID, 'product_id' => 1])['id'];

        $reel = ProductReel::find($id);
        $this->assertSame(self::GUID, $reel->bunny_video_id);
        $this->assertSame(1, $reel->product_id);
        $this->assertTrue($reel->is_active);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://video.bunnycdn.com/library/12345/videos/' . self::GUID
                && $request->hasHeader('AccessKey', 'test-key');
        });
    }

    public function test_index_shows_price_and_stock_from_the_product()
    {
        $this->fakeBunny(4);
        $this->store(['video' => self::GUID, 'product_id' => 1, 'title' => 'ريل البلوزة']);

        $reel = $this->index()[0];

        $this->assertSame('ريل البلوزة', $reel['title']);
        $this->assertSame('https://vz-test.b-cdn.net/' . self::GUID . '/play_480p.mp4', $reel['video_url']);
        $this->assertEquals(89, $reel['product']['price']);
        $this->assertEquals(7, $reel['product']['stock']);
        $this->assertTrue($reel['product_visible']);
        $this->assertArrayNotHasKey('cost', $reel['product']);
    }

    public function test_rejects_bad_links_missing_or_processing_videos_and_duplicates()
    {
        $this->assertVideoError(['video' => 'not a bunny link', 'product_id' => 1], 'لا يحتوي على معرّف');

        $this->fakeBunny(404);
        $this->assertVideoError(['video' => self::GUID, 'product_id' => 1], 'غير موجود');

        $this->fakeBunny(2);
        $this->assertVideoError(['video' => self::GUID, 'product_id' => 1], 'قيد المعالجة');

        $this->fakeBunny(4);
        $this->store(['video' => self::GUID, 'product_id' => 1]);
        $this->assertVideoError(['video' => self::GUID, 'product_id' => 2], 'مضاف مسبقاً');
    }

    public function test_rejects_deleted_or_unknown_products()
    {
        $this->fakeBunny(4);

        foreach ([3, 999] as $productId) {
            try {
                $this->store(['video' => self::GUID, 'product_id' => $productId]);
                $this->fail('Expected a validation error');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('product_id', $e->errors());
            }
        }
    }

    public function test_update_can_change_product_and_hide_without_rechecking_bunny()
    {
        $this->fakeBunny(4);
        $id = $this->store(['video' => self::GUID, 'product_id' => 1])['id'];

        $this->resetHttp();
        Http::fake(); // any call to Bunny now would return an empty 200 and fail the status check
        $this->controller()->update(
            $this->request(['video' => self::GUID, 'product_id' => 2, 'is_active' => false, 'sort_order' => 3]),
            new BunnyStreamService(),
            $id
        );

        $reel = ProductReel::find($id);
        $this->assertSame(2, $reel->product_id);
        $this->assertFalse($reel->is_active);
        $this->assertSame(3, $reel->sort_order);
        Http::assertNothingSent();
    }

    public function test_update_to_a_new_video_is_checked_against_bunny()
    {
        $this->fakeBunny(4);
        $id = $this->store(['video' => self::GUID, 'product_id' => 1])['id'];

        $this->fakeBunny(404);
        $this->expectException(ValidationException::class);
        $this->controller()->update(
            $this->request(['video' => self::OTHER_GUID, 'product_id' => 1]),
            new BunnyStreamService(),
            $id
        );
    }

    public function test_delete_only_removes_the_reel()
    {
        $this->fakeBunny(4);
        $id = $this->store(['video' => self::GUID, 'product_id' => 1])['id'];

        $this->resetHttp();
        Http::fake();
        $this->controller()->destroy($this->request(), $id);

        $this->assertNull(ProductReel::find($id));
        $this->assertNotNull(ProductReel::withTrashed()->find($id));
        $this->assertSame(1, DB::table('products')->where('id', 1)->whereNull('deleted_at')->count());
        Http::assertNothingSent();
    }

    public function test_product_search_by_name_or_barcode()
    {
        $byName = $this->controller()->products($this->request(['search' => 'عطر']))->getData(true)['products'];
        $this->assertSame([2], array_column($byName, 'id'));

        $byCode = $this->controller()->products($this->request(['search' => 'P1']))->getData(true)['products'];
        $this->assertSame([1], array_column($byCode, 'id'));
        $this->assertSame(7.0, (float) $byCode[0]['stock']);
    }

    public function test_non_admins_are_forbidden()
    {
        $user = User::create(['username' => 'cashier', 'email' => 'c@example.test', 'password' => bcrypt('x'), 'statut' => 1]);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->controller()->index($this->request([], $user), new BunnyStreamService());
    }

    // ------------------------------- Helpers -------------------------------

    // Each call replaces the previous fake: stacked fakes would keep answering with the first match.
    private function fakeBunny($status)
    {
        $this->resetHttp();
        Http::fake([
            'video.bunnycdn.com/*' => $status === 404
                ? Http::response(['message' => 'not found'], 404)
                : Http::response(['guid' => self::GUID, 'title' => 'clip.mp4', 'status' => $status, 'length' => 12], 200),
        ]);
    }

    private function resetHttp()
    {
        Http::swap(new \Illuminate\Http\Client\Factory());
    }

    private function assertVideoError(array $data, $messagePart)
    {
        try {
            $this->store($data);
            $this->fail('Expected a validation error');
        } catch (ValidationException $e) {
            $this->assertStringContainsString($messagePart, $e->errors()['video'][0]);
        }
    }

    private function store(array $data)
    {
        return $this->controller()->store($this->request($data), new BunnyStreamService())->getData(true);
    }

    private function index()
    {
        return $this->controller()->index($this->request(), new BunnyStreamService())->getData(true)['reels'];
    }

    private function controller(): MobileReelController
    {
        return app(MobileReelController::class);
    }

    private function request(array $data = [], User $user = null): Request
    {
        $user = $user ?: $this->admin();
        Auth::login($user);

        $request = Request::create('/api/mobile-reels', 'POST', $data);
        $request->setUserResolver(function () use ($user) {
            return $user;
        });

        return $request;
    }

    private function admin(): User
    {
        return User::firstOrCreate(['username' => 'admin'], [
            'email' => 'admin@example.test',
            'password' => bcrypt('password'),
            'statut' => 1,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);
    }
}
