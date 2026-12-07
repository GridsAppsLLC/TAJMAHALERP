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

        Schema::dropIfExists('cash_addition_edits');
        require_once database_path('migrations/2026_12_06_000001_create_cash_addition_edits_table.php');
        (new \CreateCashAdditionEditsTable)->up();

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

    public function test_admin_edit_records_before_after_and_preserves_identity(): void
    {
        $admin = $this->createUser();
        $admin->update(['username' => 'admin']);
        $id = $this->controller()->store($this->request($admin, ['amount' => 150, 'reason' => 'Original']))->getData(true)['id'];
        $row = CashAddition::findOrFail($id);
        $payload = ['amount' => '175.25', 'reason' => 'Corrected', 'notes' => 'Checked',
            'edit_reason' => 'Count correction', 'edit_version' => $this->version($row),
            'type' => 'deduction', 'user_id' => 999];
        $this->controller()->update($this->request($admin, $payload), $id);
        $after = $row->fresh();
        $this->assertSame(175.25, $after->amount);
        $this->assertSame($row->type, $after->type);
        $this->assertSame($row->user_id, $after->user_id);
        $this->assertSame($row->Ref, $after->Ref);
        $log = \DB::table('cash_addition_edits')->where('cash_addition_id', $id)->first();
        $this->assertSame('150.00', json_decode($log->before_values, true)['amount']);
        $this->assertSame('175.25', json_decode($log->after_values, true)['amount']);
        $this->assertSame($admin->id, (int) $log->edited_by);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->controller()->update($this->request($admin, $payload), $id);
    }

    public function test_deposit_linked_edit_is_rejected(): void
    {
        $admin = $this->createUser();
        $admin->update(['username' => 'admin']);
        $id = $this->controller()->store($this->request($admin, ['amount' => 150, 'reason' => 'Original']))->getData(true)['id'];
        $row = CashAddition::findOrFail($id);
        $row->update(['reservation_deposit_id' => 22]);
        $this->expectException(ValidationException::class);
        $this->controller()->update($this->request($admin, ['amount' => '100', 'reason' => 'Changed', 'edit_reason' => 'Correction', 'edit_version' => $this->version($row)]), $id);
    }

    public function test_cashier_cannot_edit_even_when_legacy_policy_allows(): void
    {
        $cashier = $this->createUser();
        $cashier->setRelation('roles', collect());
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->controller()->update($this->request($cashier, []), 1);
    }

    public function test_authorized_cashier_can_edit_own_movement_and_read_append_only_history(): void
    {
        $cashier = $this->createUser();
        $cashier->setRelation('roles', collect([new class {
            public $name = 'Cashier';
            public $label = 'Cashier';
            public function inRole($permission) { return $permission === 'take_edit'; }
        }]));
        $id = $this->controller()->store($this->request($cashier, ['amount' => 150, 'reason' => 'Original']))->getData(true)['id'];
        $row = CashAddition::findOrFail($id);
        foreach (['175.25', '180.00'] as $amount) {
            $this->controller()->update($this->request($cashier, [
                'amount' => $amount, 'reason' => 'Corrected', 'edit_reason' => 'Count correction',
                'edit_version' => $this->version($row->fresh()),
            ]), $id);
        }
        $history = $this->controller()->editHistory($this->request($cashier, []), $id)->getData(true)['history'];
        $this->assertCount(2, $history);
        $this->assertSame('150.00', $history[0]['before']['amount']);
        $this->assertSame('175.25', $history[1]['before']['amount']);
        $this->assertSame('180.00', $history[1]['after']['amount']);
    }

    public function test_cashier_cannot_edit_or_read_other_cashier_history_without_record_view(): void
    {
        $admin = $this->createUser();
        $admin->update(['username' => 'admin']);
        $id = $this->controller()->store($this->request($admin, ['amount' => 150, 'reason' => 'Original']))->getData(true)['id'];
        $row = CashAddition::findOrFail($id);
        $cashier = $this->createUser();
        $cashier->setRelation('roles', collect([new class {
            public $name = 'Cashier';
            public $label = 'Cashier';
            public function inRole($permission) { return $permission === 'take_edit'; }
        }]));
        $payload = ['amount' => '190', 'reason' => 'Correction', 'edit_reason' => 'Count correction', 'edit_version' => $this->version($row)];
        foreach (['update', 'editHistory'] as $action) {
            try {
                $this->controller()->$action($this->request($cashier, $payload), $id);
                $this->fail('Unscoped cashier access was accepted');
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }
        }
        $this->assertSame(150.0, $row->fresh()->amount);
        $this->assertDatabaseMissing('cash_addition_edits', ['cash_addition_id' => $id]);
    }

    public function test_edit_requires_nonempty_reason_and_cannot_change_cancelled_movement(): void
    {
        $admin = $this->createUser();
        $admin->update(['username' => 'admin']);
        $id = $this->controller()->store($this->request($admin, ['amount' => 150, 'reason' => 'Original']))->getData(true)['id'];
        $row = CashAddition::findOrFail($id);
        $payload = ['amount' => '190', 'reason' => 'Correction', 'edit_reason' => '   ', 'edit_version' => $this->version($row)];
        try {
            $this->controller()->update($this->request($admin, $payload), $id);
            $this->fail('A blank correction reason was accepted');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('edit_reason', $e->errors());
        }
        $row->update(['status' => CashAddition::STATUS_CANCELED]);
        $payload['edit_reason'] = 'Count correction';
        $payload['edit_version'] = $this->version($row->fresh());
        try {
            $this->controller()->update($this->request($admin, $payload), $id);
            $this->fail('Cancelled movement edit was accepted');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('amount', $e->errors());
        }
        $this->assertSame(150.0, $row->fresh()->amount);
        $this->assertDatabaseMissing('cash_addition_edits', ['cash_addition_id' => $id]);
    }

    private function version(CashAddition $row): string
    {
        $method = new \ReflectionMethod(CashAdditionController::class, 'editVersion');
        $method->setAccessible(true);
        return $method->invoke($this->controller(), $row);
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
