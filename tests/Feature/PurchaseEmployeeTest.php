<?php

namespace Tests\Feature;

use App\Http\Controllers\EmployeePurchaseController;
use App\Http\Controllers\PurchaseEmployeeController;
use App\Models\EmployeePurchaseAccount;
use App\Models\PurchaseEmployee;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * مشتريات الموظفات — قائمة الموظفات وحساب واحد لكل موظفة:
 * الموظفة تُختار من القائمة، ولها دورة مفتوحة واحدة فقط في أي وقت،
 * فلا يمكن فتح حسابين لنفس الموظفة.
 */
class PurchaseEmployeeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Never execute schema-changing tests against a persistent database.
        if (config('database.default') !== 'sqlite' ||
            config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Employee purchase tests require isolated in-memory SQLite.');
        }

        foreach (['warehouses', 'products', 'product_variants', 'sales', 'employee_purchase_audits', 'employee_purchase_details', 'employee_purchase_accounts', 'purchase_employees', 'users'] as $table) {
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
        foreach (['warehouses', 'products', 'product_variants'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->increments('id');
                $table->string('name')->nullable();
                $table->string('code')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }
        Schema::create('sales', function (Blueprint $table) {
            $table->increments('id');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('purchase_employees', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('code')->nullable();
            $table->integer('client_id')->nullable()->unique();
            $table->string('phone')->nullable();
            $table->boolean('is_active')->default(1);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('employee_purchase_accounts', function (Blueprint $table) {
            $table->increments('id');
            $table->string('Ref')->unique();
            $table->integer('employee_id')->nullable();
            $table->string('employee_name');
            $table->string('employee_code')->nullable();
            $table->integer('warehouse_id');
            $table->integer('user_id');
            $table->integer('approved_by')->nullable();
            $table->integer('sale_id')->nullable();
            $table->date('month');
            $table->string('status')->default('open');
            $table->float('subtotal')->default(0);
            $table->float('discount_total')->default(0);
            $table->float('GrandTotal')->default(0);
            $table->float('salary_deducted_amount')->default(0);
            $table->float('salary_remaining_amount')->default(0);
            $table->string('salary_payment_status')->default('pending');
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('employee_purchase_details', function (Blueprint $table) {
            $table->increments('id');
            $table->timestamp('date')->nullable();
            $table->integer('employee_purchase_account_id');
            $table->integer('product_id');
            $table->integer('product_variant_id')->nullable();
            $table->integer('sale_unit_id')->nullable();
            $table->string('status')->default('held');
            $table->float('price');
            $table->float('discount')->default(0);
            $table->float('quantity');
            $table->float('total');
            $table->string('color')->nullable();
            $table->string('size')->nullable();
            $table->integer('added_by');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('employee_purchase_audits', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('employee_purchase_account_id');
            $table->integer('employee_purchase_detail_id')->nullable();
            $table->integer('user_id');
            $table->string('action');
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->timestamps();
        });
    }

    public function test_names_may_repeat_but_employee_numbers_may_not()
    {
        $first = $this->storeEmployee(['name' => 'ساميه', 'code' => '1203']);

        $second = $this->storeEmployee(['name' => '  ساميه ', 'code' => '9']);
        $this->assertNotSame($first, $second);
        $this->assertValidationError(['name' => 'هدى', 'code' => ' 1203 '], 'code');
        $this->assertValidationError(['name' => 'هدى'], 'code');
    }

    public function test_opening_the_same_employee_twice_returns_her_one_open_cycle()
    {
        $employeeId = $this->storeEmployee(['name' => 'ساميه', 'code' => '1203']);

        $first = $this->openAccount($employeeId);
        $second = $this->openAccount($employeeId);

        $this->assertSame($first, $second);
        $this->assertSame(1, EmployeePurchaseAccount::count());
        $account = EmployeePurchaseAccount::find($first);
        $this->assertSame('ساميه', $account->employee_name);
        $this->assertSame('1203', $account->employee_code);
    }

    public function test_a_new_cycle_opens_only_after_the_previous_one_is_approved()
    {
        $employeeId = $this->storeEmployee(['name' => 'ساميه']);
        $first = $this->openAccount($employeeId);
        EmployeePurchaseAccount::whereKey($first)->update(['status' => 'approved']);

        $second = $this->openAccount($employeeId);

        $this->assertNotSame($first, $second);
        $this->assertSame(2, EmployeePurchaseAccount::where('employee_id', $employeeId)->count());
    }

    public function test_cannot_reopen_an_approved_cycle_while_another_is_open()
    {
        $employeeId = $this->storeEmployee(['name' => 'ساميه']);
        $approved = $this->openAccount($employeeId);
        EmployeePurchaseAccount::whereKey($approved)->update(['status' => 'approved']);
        $this->openAccount($employeeId);

        $this->expectException(ValidationException::class);
        app(EmployeePurchaseController::class)->reopen($this->request(), $approved);
    }

    public function test_inactive_or_unknown_employees_cannot_be_opened()
    {
        $inactive = $this->storeEmployee(['name' => 'قديمة', 'is_active' => false]);

        foreach ([$inactive, 999] as $employeeId) {
            try {
                $this->openAccount($employeeId);
                $this->fail('Expected a validation error');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('employee_id', $e->errors());
            }
        }
    }

    public function test_renaming_an_employee_updates_her_cycles()
    {
        $employeeId = $this->storeEmployee(['name' => 'ساميه', 'code' => '1']);
        $cycle = $this->openAccount($employeeId);

        $this->controller()->update($this->request(['name' => 'سامية أحمد', 'code' => '77', 'phone' => '0590000000']), $employeeId);

        $account = EmployeePurchaseAccount::find($cycle);
        $this->assertSame('سامية أحمد', $account->employee_name);
        $this->assertSame('77', $account->employee_code);
    }

    public function test_delete_is_blocked_while_items_are_held_and_keeps_history_otherwise()
    {
        $employeeId = $this->storeEmployee(['name' => 'ساميه']);
        $cycle = $this->openAccount($employeeId);
        $detailId = DB::table('employee_purchase_details')->insertGetId([
            'employee_purchase_account_id' => $cycle, 'product_id' => 1, 'status' => 'held',
            'price' => 50, 'quantity' => 1, 'total' => 50, 'added_by' => 1,
        ]);

        try {
            $this->controller()->destroy($this->request(), $employeeId);
            $this->fail('Expected a validation error');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('employee', $e->errors());
        }

        // Items returned: the (now empty) open cycle goes, the employee leaves the dropdown.
        DB::table('employee_purchase_details')->where('id', $detailId)->update(['status' => 'returned']);
        $this->controller()->destroy($this->request(), $employeeId);

        $this->assertNull(PurchaseEmployee::find($employeeId));
        $this->assertNull(EmployeePurchaseAccount::find($cycle));
        $this->assertNotNull(EmployeePurchaseAccount::withTrashed()->find($cycle));
    }

    public function test_list_summarises_each_employee_account()
    {
        $employeeId = $this->storeEmployee(['name' => 'ساميه']);
        $approved = $this->openAccount($employeeId);
        EmployeePurchaseAccount::whereKey($approved)->update([
            'status' => 'approved', 'GrandTotal' => 250, 'salary_deducted_amount' => 200, 'salary_remaining_amount' => 50,
        ]);
        $open = $this->openAccount($employeeId);
        EmployeePurchaseAccount::whereKey($open)->update(['GrandTotal' => 80, 'salary_remaining_amount' => 80]);

        $row = $this->controller()->index($this->request())->getData(true)['employees'][0];

        $this->assertSame(2, $row['cycles_count']);
        $this->assertSame($open, $row['open_cycle']['id']);
        $this->assertEquals(330, $row['total_purchases']);
        $this->assertEquals(200, $row['total_deducted']);
        $this->assertEquals(130, $row['total_remaining']);
    }

    public function test_account_refs_never_reuse_a_deleted_cycles_number()
    {
        $employeeId = $this->storeEmployee(['name' => 'ساميه']);
        $cycle = $this->openAccount($employeeId);
        EmployeePurchaseAccount::whereKey($cycle)->delete();

        $next = $this->openAccount($employeeId);

        $this->assertNotSame(
            EmployeePurchaseAccount::withTrashed()->find($cycle)->Ref,
            EmployeePurchaseAccount::find($next)->Ref
        );
    }

    public function test_salary_deduction_cannot_exceed_the_cycle_total()
    {
        $employeeId = $this->storeEmployee(['name' => 'ساميه']);
        $cycle = $this->openAccount($employeeId);
        EmployeePurchaseAccount::whereKey($cycle)->update(['GrandTotal' => 150]);
        $controller = app(EmployeePurchaseController::class);

        try {
            $controller->salaryDeduction($this->request(['salary_deducted_amount' => 333]), $cycle);
            $this->fail('Expected a validation error');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('salary_deducted_amount', $e->errors());
        }
        $this->assertEquals(0, EmployeePurchaseAccount::find($cycle)->salary_deducted_amount);

        $controller->salaryDeduction($this->request(['salary_deducted_amount' => 150]), $cycle);
        $account = EmployeePurchaseAccount::find($cycle);
        $this->assertEquals(150, $account->salary_deducted_amount);
        $this->assertSame('paid', $account->salary_payment_status);
    }

    // ------------------------------- Helpers -------------------------------

    private function storeEmployee(array $data)
    {
        static $nextCode = 5000;
        $data += ['code' => (string) $nextCode++, 'phone' => '0590000000'];

        return $this->controller()->store($this->request($data))->getData(true)['id'];
    }

    private function openAccount($employeeId)
    {
        return app(EmployeePurchaseController::class)
            ->store($this->request(['employee_id' => $employeeId, 'warehouse_id' => 1]))
            ->getData(true)['id'];
    }

    private function assertValidationError(array $data, $field)
    {
        try {
            $this->controller()->store($this->request($data));
            $this->fail('Expected a validation error on ' . $field);
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($field, $e->errors());
        }
    }

    private function controller(): PurchaseEmployeeController
    {
        return app(PurchaseEmployeeController::class);
    }

    private function request(array $data = []): Request
    {
        $user = User::firstOrCreate(['username' => 'admin'], ['email' => 'admin@example.test', 'password' => bcrypt('x'), 'statut' => 1]);
        // The policies resolve the user through the api guard, as in a real dashboard request.
        $this->actingAs($user, 'api');

        $request = Request::create('/api/test', 'POST', $data);
        $request->setUserResolver(function () use ($user) {
            return $user;
        });
        app()->instance('request', $request);

        return $request;
    }
}
