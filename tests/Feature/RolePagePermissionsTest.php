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
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Permission tests require isolated in-memory SQLite.');
        }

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

    public function test_cashier_transaction_permissions_do_not_grant_category_management()
    {
        $permissions = ['expense_view', 'expense_add', 'expense_edit', 'expense_delete', 'take_view', 'take_add', 'take_edit', 'take_delete'];
        foreach ($permissions as $name) {
            DB::table('permissions')->insert(['name' => $name]);
        }
        $request = $this->requestAs($permissions);
        Auth::setUser($request->user());
        $this->assertFalse($request->user()->hasAdminFeatureAccess());
        $this->assertTrue($request->user()->roles()->first()->inRole('expense_edit'));
        $this->assertTrue($request->user()->roles()->first()->inRole('take_edit'));
        foreach ([app(\App\Http\Controllers\CategoryExpenseController::class), app(TakeCategoryController::class)] as $controller) {
            foreach (['index', 'store', 'update', 'destroy', 'delete_by_selection'] as $method) {
                try {
                    $controller->{$method}($request, 1);
                    $this->fail('Cashier must not manage categories: ' . $method);
                } catch (HttpException $e) {
                    $this->assertSame(403, $e->getStatusCode());
                }
            }
        }
    }

    public function test_expense_category_policy_checks_admin_not_transaction_permissions()
    {
        $request = $this->requestAs([]);
        $cashier = $request->user();
        $policy = new \App\Policies\ExpenseCategoryPolicy();
        foreach (['view', 'create', 'update', 'delete'] as $ability) {
            $this->assertFalse($policy->{$ability}($cashier));
        }
        $cashier->username = 'admin';
        foreach (['view', 'create', 'update', 'delete'] as $ability) {
            $this->assertTrue($policy->{$ability}($cashier));
        }
    }
}
