<?php

namespace Tests\Feature;

use App\Http\Controllers\CashAdditionController;
use App\Models\CashAddition;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CashAdditionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('cash_additions');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('clients');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('firstname')->nullable();
            $table->string('lastname')->nullable();
            $table->string('username')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('phone')->nullable();
            $table->integer('role_id')->nullable();
            $table->boolean('statut')->default(1);
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('clients', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->integer('code')->nullable();
            $table->string('phone')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sales', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('user_id');
            $table->timestamp('date');
            $table->string('Ref');
            $table->integer('client_id');
            $table->integer('warehouse_id')->nullable();
            $table->double('GrandTotal')->default(0);
            $table->double('paid_amount')->default(0);
            $table->string('payment_statut')->nullable();
            $table->string('statut')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('cash_additions', function (Blueprint $table) {
            $table->increments('id');
            $table->string('Ref')->unique();
            $table->integer('reservation_deposit_id')->nullable();
            $table->timestamp('date');
            $table->string('type')->default(CashAddition::TYPE_ADDITION);
            $table->integer('user_id');
            $table->integer('created_by');
            $table->integer('sale_id')->nullable();
            $table->string('sale_ref')->nullable();
            $table->string('order_number')->nullable();
            $table->string('reason')->nullable();
            $table->string('delivery_employee')->nullable();
            $table->double('amount');
            $table->string('status')->default(CashAddition::STATUS_ACTIVE);
            $table->text('notes')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->integer('canceled_by')->nullable();
            $table->timestamp('canceled_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Gate::before(function () {
            return true;
        });
    }

    public function test_lookup_sale_accepts_invoice_number_without_sale_prefix(): void
    {
        $user = $this->createUser();
        $this->createSale($user, 'SL_5555_12121');

        $response = $this->controller()->lookupSale($this->request($user, [
            'sale_ref' => '12121',
        ]));

        $data = $response->getData(true);

        $this->assertSame('SL_5555_12121', $data['sale']['Ref']);
        $this->assertFalse($data['collected']);
    }

    public function test_store_saves_cash_addition_and_blocks_duplicate_active_collection(): void
    {
        $user = $this->createUser();
        $this->createSale($user, 'SL_12121');

        $response = $this->controller()->store($this->request($user, [
            'sale_ref' => '12121',
            'amount' => 3000,
            'order_number' => '100',
            'reason' => 'تحاصيل اونلاين',
            'delivery_employee' => 'azxax',
            'notes' => 'test',
        ]));

        $this->assertTrue($response->getData(true)['success']);
        $this->assertDatabaseHas('cash_additions', [
            'sale_ref' => 'SL_12121',
            'amount' => 3000,
            'order_number' => '100',
            'reason' => 'تحاصيل اونلاين',
            'delivery_employee' => 'azxax',
            'status' => CashAddition::STATUS_ACTIVE,
        ]);

        $this->expectException(ValidationException::class);

        $this->controller()->store($this->request($user, [
            'sale_ref' => 'SL_12121',
            'amount' => 3000,
            'reason' => 'تحاصيل اونلاين',
        ]));
    }

    public function test_store_requires_only_amount(): void
    {
        $user = $this->createUser();

        $response = $this->controller()->store($this->request($user, [
            'amount' => 150,
            'reason' => 'اخرى',
        ]));

        $this->assertTrue($response->getData(true)['success']);
        $this->assertDatabaseHas('cash_additions', [
            'amount' => 150,
            'sale_id' => null,
            'sale_ref' => null,
            'order_number' => null,
            'reason' => 'اخرى',
            'delivery_employee' => null,
            'status' => CashAddition::STATUS_ACTIVE,
        ]);
    }

    private function controller(): CashAdditionController
    {
        return app(CashAdditionController::class);
    }

    private function request(User $user, array $data): Request
    {
        Auth::login($user);

        $request = Request::create('/api/cash-additions', 'POST', $data);
        $request->setUserResolver(function () use ($user) {
            return $user;
        });

        return $request;
    }

    private function createUser(): User
    {
        return User::create([
            'firstname' => 'Test',
            'lastname' => 'Cashier',
            'username' => 'cashier',
            'email' => 'cashier@example.test',
            'password' => bcrypt('password'),
            'phone' => '000',
            'role_id' => 1,
            'statut' => 1,
        ]);
    }

    private function createSale(User $user, string $ref): void
    {
        $clientId = \DB::table('clients')->insertGetId([
            'name' => 'Walk in',
            'code' => 1,
            'phone' => '000',
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        \DB::table('sales')->insert([
            'user_id' => $user->id,
            'date' => Carbon::now(),
            'Ref' => $ref,
            'client_id' => $clientId,
            'warehouse_id' => 1,
            'GrandTotal' => 3000,
            'paid_amount' => 0,
            'payment_statut' => 'unpaid',
            'statut' => 'completed',
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);
    }
}
