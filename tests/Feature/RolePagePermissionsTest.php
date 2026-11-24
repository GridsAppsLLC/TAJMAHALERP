<?php

namespace Tests\Feature;

use App\Http\Controllers\CashierDiscrepancyController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\CustomerExchangeController;
use App\Http\Controllers\TakeCategoryController;
use App\Models\User;
use App\Services\CustomerExchangeService;
use App\Services\RewardsService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class RolePagePermissionsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['permission_role', 'permissions', 'role_user', 'roles', 'users'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('username')->nullable();
            $table->integer('role_id')->nullable();
            $table->boolean('statut')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('roles', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('label')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('role_user', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('user_id');
            $table->integer('role_id');
            $table->timestamps();
        });
        Schema::create('permissions', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('permission_role', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('permission_id');
            $table->integer('role_id');
            $table->timestamps();
        });

        foreach (['Pos_view', 'Sales_view', 'Customers_view', 'Reports_customers', 'cashier_discrepancies_admin'] as $name) {
            DB::table('permissions')->insert(['name' => $name]);
        }

        $this->mock(RewardsService::class, function ($mock) {
            $mock->shouldReceive('settings')->andReturn([]);
        });
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    private function requestAs(array $permissions)
    {
        DB::table('roles')->insert(['id' => 2, 'name' => 'كاشير']);
        DB::table('users')->insert(['id' => 4, 'username' => 'cashier', 'role_id' => 2]);
        DB::table('role_user')->insert(['user_id' => 4, 'role_id' => 2]);
        foreach ($permissions as $name) {
            DB::table('permission_role')->insert([
                'role_id' => 2,
                'permission_id' => DB::table('permissions')->where('name', $name)->value('id'),
            ]);
        }

        $user = User::find(4);
        $request = Request::create('/api/test');
        $request->setUserResolver(function () use ($user) {
            return $user;
        });

        return $request;
    }

    public function test_pos_role_loads_rewards_settings_without_customers_page_access()
    {
        $response = app(ClientController::class)->rewardsSettings($this->requestAs(['Pos_view']));

        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_rewards_settings_stay_closed_without_pos_or_customers_access()
    {
        $this->expectException(AuthorizationException::class);

        app(ClientController::class)->rewardsSettings($this->requestAs([]));
    }

    public function test_customers_report_permission_opens_the_exchanges_report()
    {
        $service = Mockery::mock(CustomerExchangeService::class);
        $service->shouldReceive('report')->once()->andReturn([]);

        $response = app(CustomerExchangeController::class)
            ->report($this->requestAs(['Reports_customers']), $service);

        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_exchanges_report_stays_closed_without_either_permission()
    {
        $this->expectException(AuthorizationException::class);

        app(CustomerExchangeController::class)
            ->report($this->requestAs(['Pos_view']), Mockery::mock(CustomerExchangeService::class));
    }

    public function test_role_checkbox_opens_an_admin_feature_page()
    {
        $request = $this->requestAs(['cashier_discrepancies_admin']);

        $this->assertTrue($request->user()->hasFeaturePermission('cashier_discrepancies_admin'));
        $this->assertFalse($request->user()->hasFeaturePermission('employee_wages_admin'));
    }

    public function test_admin_feature_page_stays_closed_without_its_checkbox()
    {
        $this->expectException(HttpException::class);

        app(CashierDiscrepancyController::class)->index($this->requestAs(['Pos_view']));
    }

    public function test_cashier_sees_every_take_category_but_manages_only_their_own()
    {
        Schema::dropIfExists('take_categories');
        Schema::create('take_categories', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('user_id');
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        DB::table('take_categories')->insert([
            ['id' => 1, 'user_id' => 1, 'name' => 'هدايا'],
            ['id' => 2, 'user_id' => 4, 'name' => 'ضيافة'],
        ]);
        DB::table('permissions')->insert(['name' => 'take_view']);

        $request = $this->requestAs(['take_view']);
        Auth::setUser($request->user());
        $request->merge(['limit' => 10]);

        $rows = app(TakeCategoryController::class)->index($request)->getData(true)['take_categories'];

        $this->assertSame([true, false], array_column($rows, 'can_manage'));
    }
}
