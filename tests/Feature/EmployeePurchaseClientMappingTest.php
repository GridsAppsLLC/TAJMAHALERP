<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\EmployeePurchaseAccount;
use App\Models\PurchaseEmployee;
use App\Services\EmployeePurchaseClientService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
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
}
