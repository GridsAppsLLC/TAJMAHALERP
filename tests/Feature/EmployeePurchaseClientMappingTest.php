<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\EmployeePurchaseAccount;
use App\Models\PurchaseEmployee;
use App\Services\EmployeePurchaseClientService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EmployeePurchaseClientMappingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Never execute schema-changing tests against a persistent database.
        if (config('database.default') !== 'sqlite' ||
            config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Employee purchase tests require isolated in-memory SQLite.');
        }
        Schema::dropIfExists('purchase_employees');
        Schema::dropIfExists('clients');
        Schema::create('clients', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('code');
            $table->string('name');
            $table->string('city');
            $table->string('phone');
            $table->string('adresse')->nullable();
            $table->string('reward_status')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('purchase_employees', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('code');
            $table->string('phone')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('client_id')->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function test_conflicting_active_and_deleted_customer_codes_are_never_adopted()
    {
        $active = Client::create(['name' => 'Unrelated', 'code' => 2, 'city' => '-', 'phone' => '-']);
        $deleted = Client::create(['name' => 'Deleted', 'code' => 3, 'city' => '-', 'phone' => '-']);
        $deleted->deleted_at = now();
        $deleted->save();
        $service = app(EmployeePurchaseClientService::class);
        foreach ([$active, $deleted] as $legacy) {
            $employee = PurchaseEmployee::create(['name' => 'Same name', 'code' => (string) $legacy->code, 'phone' => '123']);
            $account = new EmployeePurchaseAccount(['employee_id' => $employee->id, 'employee_name' => $employee->name, 'employee_code' => $employee->code]);
            $client = $service->resolve($account);
            $this->assertNotSame($legacy->id, $client->id);
            $this->assertSame($client->id, $employee->fresh()->client_id);
            $this->assertSame($client->id, $service->resolve($account)->id);
            $this->assertSame('Same name', $client->name);
            $this->assertSame('-', $client->phone);
            $this->assertSame('blocked', $client->reward_status);
        }
        $this->assertSame(4, Client::count());
        $this->assertSame(4, Client::distinct()->count('code'));
        $this->assertSame('Unrelated', $active->fresh()->name);
        $this->assertNotNull($deleted->fresh()->deleted_at);
    }

    public function test_deleted_employee_can_only_be_resolved_for_explicit_history_repair()
    {
        $employee = PurchaseEmployee::create(['name' => 'Historical', 'code' => '3']);
        $employee->delete();
        $account = new EmployeePurchaseAccount(['employee_id' => $employee->id]);
        $service = app(EmployeePurchaseClientService::class);
        $client = $service->resolve($account, true);
        $this->assertSame('Historical', $client->name);
        $this->expectException(ValidationException::class);
        $service->resolve($account);
    }

    public function test_existing_employee_mapping_survives_code_and_name_changes()
    {
        $employee = PurchaseEmployee::create(['name' => 'Before', 'code' => '3']);
        $account = new EmployeePurchaseAccount(['employee_id' => $employee->id]);
        $service = app(EmployeePurchaseClientService::class);
        $client = $service->resolve($account);
        $employee->update(['name' => 'After', 'code' => '4']);
        $resolved = $service->resolve($account);
        $this->assertSame($client->id, $resolved->id);
        $this->assertSame('After', $resolved->name);
        $this->assertSame(1, Client::count());
    }

    public function test_mapped_deleted_customer_is_not_silently_replaced()
    {
        $employee = PurchaseEmployee::create(['name' => 'Employee', 'code' => '3']);
        $account = new EmployeePurchaseAccount(['employee_id' => $employee->id]);
        $service = app(EmployeePurchaseClientService::class);
        $client = $service->resolve($account);
        $client->deleted_at = now();
        $client->save();
        $this->expectException(ValidationException::class);
        $service->resolve($account);
    }

    private function repairFixture(bool $deletedSale = false): array
    {
        Schema::create('employee_purchase_accounts', function (Blueprint $table) {
            $table->increments('id');
            $table->string('Ref');
            $table->integer('employee_id');
            $table->integer('sale_id');
            $table->integer('warehouse_id');
            $table->decimal('GrandTotal', 12, 2);
            $table->string('status');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('sales', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('client_id');
            $table->integer('warehouse_id');
            $table->string('statut');
            $table->text('notes')->nullable();
            $table->decimal('GrandTotal', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->string('payment_statut')->default('unpaid');
            $table->timestamps();
            $table->softDeletes();
        });
        foreach (['employee_purchase_details', 'sale_details'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name) {
                $table->increments('id');
                if ($name === 'employee_purchase_details') {
                    $table->integer('employee_purchase_account_id');
                    $table->string('status');
                    $table->softDeletes();
                } else {
                    $table->integer('sale_id');
                }
                $table->integer('product_id');
                $table->integer('product_variant_id')->nullable();
                $table->integer('sale_unit_id')->nullable();
                foreach (['quantity', 'price', 'discount', 'total'] as $column) {
                    $table->decimal($column, 12, 2);
                }
            });
        }
        foreach (['payment_sales', 'reward_point_transactions', 'sale_returns'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name) {
                $table->increments('id');
                $table->integer($name === 'sale_returns' ? 'client_id' : 'sale_id');
                $table->softDeletes();
            });
        }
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
        $client = Client::create(['name' => 'Unrelated', 'code' => 3, 'city' => '-', 'phone' => '-']);
        $client->deleted_at = now();
        $client->save();
        $employee = PurchaseEmployee::create(['name' => 'Employee', 'code' => '3']);
        $employee->delete();
        $saleId = DB::table('sales')->insertGetId([
            'client_id' => $client->id, 'warehouse_id' => 1, 'statut' => 'completed',
            'notes' => 'مشتريات موظفة EP_TEST', 'GrandTotal' => 135,
            'deleted_at' => $deletedSale ? now() : null,
        ]);
        $ordinaryId = DB::table('sales')->insertGetId([
            'client_id' => $client->id, 'warehouse_id' => 1, 'statut' => 'completed', 'GrandTotal' => 80,
        ]);
        $accountId = DB::table('employee_purchase_accounts')->insertGetId([
            'Ref' => 'EP_TEST', 'employee_id' => $employee->id, 'sale_id' => $saleId,
            'warehouse_id' => 1, 'GrandTotal' => 135, 'status' => 'approved',
        ]);
        $line = ['product_id' => 9, 'quantity' => 1, 'price' => 150, 'discount' => 15, 'total' => 135];
        DB::table('employee_purchase_details')->insert($line + ['employee_purchase_account_id' => $accountId, 'status' => 'held']);
        DB::table('sale_details')->insert($line + ['sale_id' => $saleId]);
        return [$client->id, $employee->id, $saleId, $ordinaryId];
    }

    public function test_repair_dry_run_then_apply_is_idempotent_and_preserves_ordinary_sales()
    {
        [$oldId, $employeeId, $saleId, $ordinaryId] = $this->repairFixture();
        $before = DB::table('sale_details')->get()->toArray();
        $this->artisan('employee-purchases:repair-sales', ['--dry-run' => true])->assertExitCode(0);
        $this->assertSame(1, Client::count());
        $this->assertEquals($oldId, DB::table('sales')->where('id', $saleId)->value('client_id'));
        $this->artisan('employee-purchases:repair-sales', ['--apply' => true, '--ref' => ['EP_TEST']])->assertExitCode(0);
        $mapped = PurchaseEmployee::withTrashed()->findOrFail($employeeId)->client_id;
        $this->assertNotEquals($oldId, $mapped);
        $this->assertEquals($mapped, DB::table('sales')->where('id', $saleId)->value('client_id'));
        $this->assertEquals($oldId, DB::table('sales')->where('id', $ordinaryId)->value('client_id'));
        $this->assertEquals($before, DB::table('sale_details')->get()->toArray());
        $this->assertEquals(0, DB::table('sales')->where('id', $saleId)->value('paid_amount'));
        $this->artisan('employee-purchases:repair-sales', ['--apply' => true, '--ref' => ['EP_TEST']])->assertExitCode(0);
        $this->assertSame(2, Client::count());
        $this->assertSame(1, DB::table('employee_purchase_audits')->count());
    }

    public function test_repair_refuses_deleted_sales_and_unscoped_apply()
    {
        [$oldId, $employeeId, $saleId] = $this->repairFixture(true);
        $this->artisan('employee-purchases:repair-sales', ['--apply' => true])->assertExitCode(1);
        $this->artisan('employee-purchases:repair-sales', ['--apply' => true, '--ref' => ['EP_TEST']])->assertExitCode(1);
        $this->assertEquals($oldId, DB::table('sales')->where('id', $saleId)->value('client_id'));
        $this->assertNull(PurchaseEmployee::withTrashed()->findOrFail($employeeId)->client_id);
        $this->assertSame(1, Client::count());
    }

    public function test_repair_refuses_sales_with_financial_activity()
    {
        [$oldId, $employeeId, $saleId] = $this->repairFixture();
        DB::table('payment_sales')->insert(['sale_id' => $saleId, 'deleted_at' => now()]);
        $this->artisan('employee-purchases:repair-sales', ['--apply' => true, '--ref' => ['EP_TEST']])->assertExitCode(1);
        $this->assertEquals($oldId, DB::table('sales')->where('id', $saleId)->value('client_id'));
        $this->assertSame(1, Client::count());
        $this->assertSame(0, DB::table('employee_purchase_audits')->count());
    }
}
