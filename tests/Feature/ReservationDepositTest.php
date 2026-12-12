<?php

namespace Tests\Feature;

use App\Http\Controllers\ReservationDepositController;
use App\Models\Client;
use App\Models\Reservation;
use App\Models\ReservationDeposit;
use App\Models\ReservationDepositLog;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReservationDepositTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('This test requires an isolated in-memory SQLite database.');
        }

        Schema::dropIfExists('cash_additions');
        require_once database_path('migrations/2026_08_29_000003_create_cash_additions_table.php');
        require_once database_path('migrations/2026_09_08_000002_add_type_to_cash_additions_table.php');
        (new \CreateCashAdditionsTable)->up();
        (new \AddTypeToCashAdditionsTable)->up();
        Schema::table('cash_additions', function (Blueprint $table) {
            $table->integer('reservation_deposit_id')->nullable()->index();
        });

        Schema::dropIfExists('reservation_deposit_logs');
        Schema::dropIfExists('reservation_deposits');
        Schema::dropIfExists('reservations');
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('roles');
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
            $table->string('phone2')->nullable();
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

        Schema::create('permissions', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('label')->nullable();
            $table->timestamps();
        });

        Schema::create('permission_role', function (Blueprint $table) {
            $table->integer('permission_id');
            $table->integer('role_id');
        });

        Schema::create('reservations', function (Blueprint $table) {
            $table->increments('id');
            $table->string('Ref')->unique();
            $table->integer('client_id');
            $table->integer('warehouse_id');
            $table->integer('user_id');
            $table->integer('delivered_by')->nullable();
            $table->timestamp('date');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->string('status')->default(Reservation::STATUS_ACTIVE);
            $table->double('tax_rate')->default(0);
            $table->double('TaxNet')->default(0);
            $table->double('discount')->default(0);
            $table->double('shipping')->default(0);
            $table->double('GrandTotal')->default(0);
            $table->double('deposit_amount')->default(0);
            $table->string('deposit_reglement')->nullable();
            $table->double('remaining_amount')->default(0);
            $table->integer('sale_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('reservation_deposits', function (Blueprint $table) {
            $table->increments('id');
            $table->string('Ref')->unique();
            $table->integer('reservation_id')->nullable();
            $table->integer('client_id');
            $table->integer('received_by');
            $table->double('amount');
            $table->double('reservation_total')->default(0);
            $table->double('remaining_amount')->default(0);
            $table->string('Reglement')->nullable();
            $table->string('status')->default(ReservationDeposit::STATUS_ACTIVE);
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->integer('used_by')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->integer('refunded_by')->nullable();
            $table->integer('approved_by')->nullable();
            $table->text('refund_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('reservation_deposit_logs', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('reservation_deposit_id');
            $table->integer('user_id');
            $table->string('action');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::dropIfExists('reservation_deposit_events');
        require_once database_path('migrations/2026_12_06_000002_create_reservation_deposit_events_table.php');
        (new \CreateReservationDepositEventsTable)->up();

        Gate::before(function ($user) {
            return in_array($user->username, ['cashier_first', 'cashier_second', 'ordinary_cashier']) ? false : true;
        });
    }

    public function test_reservation_deposits_list_show_filter_and_refund(): void
    {
        $admin = $this->createUser('admin');
        $client = Client::create([
            'name' => 'Ali Family',
            'code' => 1,
            'phone' => '0598579108',
        ]);
        $reservation = Reservation::create([
            'Ref' => 'RS_0001',
            'client_id' => $client->id,
            'warehouse_id' => 1,
            'user_id' => $admin->id,
            'date' => '2026-08-29 22:22:00',
            'GrandTotal' => 50,
            'deposit_amount' => 20,
            'deposit_reglement' => 'cash',
            'remaining_amount' => 30,
        ]);
        $deposit = ReservationDeposit::create([
            'Ref' => 'DEP_0001',
            'reservation_id' => $reservation->id,
            'client_id' => $client->id,
            'received_by' => $admin->id,
            'amount' => 20,
            'reservation_total' => 50,
            'remaining_amount' => 30,
            'Reglement' => 'cash',
            'status' => ReservationDeposit::STATUS_ACTIVE,
            'paid_at' => '2026-08-29 22:22:00',
            'notes' => 'Reservation deposit RS_0001',
        ]);
        ReservationDepositLog::create([
            'reservation_deposit_id' => $deposit->id,
            'user_id' => $admin->id,
            'action' => 'created',
            'notes' => 'Reservation deposit RS_0001',
        ]);

        $list = $this->controller()->index($this->request($admin, [
            'search' => '0598579108',
            'status' => ReservationDeposit::STATUS_ACTIVE,
            'date' => '2026-08-29',
            'limit' => 10,
        ]))->getData(true);

        $this->assertSame(1, $list['totalRows']);
        $this->assertSame('DEP_0001', $list['deposits'][0]['Ref']);
        $this->assertSame('RS_0001', $list['deposits'][0]['reservation_ref']);
        $this->assertSame('Ali', $list['deposits'][0]['client_first_name']);
        $this->assertSame('Family', $list['deposits'][0]['client_family_name']);
        $this->assertSame('20.00', $list['deposits'][0]['amount']);
        $this->assertSame('30.00', $list['deposits'][0]['remaining_amount']);
        $this->assertSame('2026-08-29', $list['deposits'][0]['paid_date']);
        $this->assertSame('22:22', $list['deposits'][0]['paid_time']);

        $details = $this->controller()->show($this->request($admin), $deposit->id)->getData(true)['deposit'];

        $this->assertSame('Ali Family', $details['client_name']);
        $this->assertCount(1, $details['logs']);
        $this->assertSame('created', $details['logs'][0]['action']);

        $this->controller()->refund($this->request($admin, [
            'refund_reason' => 'customer canceled',
        ]), $deposit->id);

        $refunded = $deposit->fresh();
        $reservation = $reservation->fresh();

        $this->assertSame(ReservationDeposit::STATUS_REFUNDED, $refunded->status);
        $this->assertSame($admin->id, $refunded->refunded_by);
        $this->assertSame($admin->id, $refunded->approved_by);
        $this->assertSame('customer canceled', $refunded->refund_reason);
        $this->assertSame(0.0, (float) $reservation->deposit_amount);
        $this->assertSame(50.0, (float) $reservation->remaining_amount);

        $this->assertSame(1, ReservationDepositLog::where('reservation_deposit_id', $deposit->id)->where('action', 'refunded')->count());
    }

    public function test_refund_blocks_non_active_deposit(): void
    {
        $admin = $this->createUser('admin');
        $client = Client::create(['name' => 'Used Client', 'code' => 2]);
        $reservation = Reservation::create([
            'Ref' => 'RS_0002',
            'client_id' => $client->id,
            'warehouse_id' => 1,
            'user_id' => $admin->id,
            'date' => Carbon::now(),
            'GrandTotal' => 100,
            'deposit_amount' => 40,
            'remaining_amount' => 60,
        ]);
        $deposit = ReservationDeposit::create([
            'Ref' => 'DEP_0002',
            'reservation_id' => $reservation->id,
            'client_id' => $client->id,
            'received_by' => $admin->id,
            'amount' => 40,
            'reservation_total' => 100,
            'remaining_amount' => 60,
            'status' => ReservationDeposit::STATUS_USED,
            'paid_at' => Carbon::now(),
        ]);

        $this->expectException(ValidationException::class);

        $this->controller()->refund($this->request($admin, [
            'refund_reason' => 'should fail',
        ]), $deposit->id);
    }

    public function test_authorized_cashiers_share_deposits_without_record_view(): void
    {
        $first = $this->createUser('cashier_first');
        $second = $this->createUser('cashier_second');
        \DB::table('roles')->whereIn('id', [$first->role_id, $second->role_id])
            ->update(['name' => 'Cashier', 'label' => 'Cashier']);
        \DB::table('permission_role')->whereIn('role_id', [$first->role_id, $second->role_id])->delete();

        $permissionId = \DB::table('permissions')->insertGetId(['name' => 'reservation_deposits_admin', 'label' => 'Deposits']);
        foreach ([$first, $second] as $user) {
            \DB::table('permission_role')->insert(['permission_id' => $permissionId, 'role_id' => $user->role_id]);
        }
        $first = $first->fresh();
        $second = $second->fresh();
        $this->assertFalse($second->hasAdminFeatureAccess());
        $this->assertTrue($second->hasFeaturePermission('reservation_deposits_admin'));

        $client = Client::create(['name' => 'Shared client', 'code' => 17, 'phone' => '0598000001']);
        $deposit = ReservationDeposit::create([
            'Ref' => 'DEP_SHARED', 'client_id' => $client->id, 'received_by' => $first->id,
            'amount' => 100, 'status' => ReservationDeposit::STATUS_ACTIVE, 'paid_at' => now(),
        ]);
        $removed = ReservationDeposit::create([
            'Ref' => 'DEP_DELETED', 'client_id' => $client->id, 'received_by' => $first->id,
            'amount' => 10, 'status' => ReservationDeposit::STATUS_ACTIVE, 'paid_at' => now(),
        ]);
        $removed->delete();

        foreach ([$first, $second] as $user) {
            $this->assertFalse($user->roles()->first()->inRole('record_view'));
            $list = $this->controller()->index($this->request($user, ['search' => '0598000001']))->getData(true);
            $this->assertSame(1, $list['totalRows']);
            $this->assertSame('DEP_SHARED', $list['deposits'][0]['Ref']);
            $this->assertSame('cashier_first', $list['deposits'][0]['received_by_name']);
        }
        $this->assertSame('100.00', $this->controller()->show($this->request($second), $deposit->id)->getData(true)['deposit']['amount']);
        $deposit->update(['status' => ReservationDeposit::STATUS_USED]);
        $list = $this->controller()->index($this->request($second, ['status' => ReservationDeposit::STATUS_ACTIVE]))->getData(true);
        $this->assertSame(0, $list['totalRows']);
    }

    public function test_shared_visibility_does_not_grant_refund_permission(): void
    {
        $cashier = $this->createUser('ordinary_cashier');
        \DB::table('roles')->where('id', $cashier->role_id)->update(['name' => 'Cashier', 'label' => 'Cashier']);
        \DB::table('permission_role')->where('role_id', $cashier->role_id)->delete();
        $cashier = $cashier->fresh();
        foreach (['index', 'show', 'refund'] as $action) {
            try {
                $this->controller()->{$action}($this->request($cashier, ['refund_reason' => 'test']), 1);
                $this->fail('Unauthorized deposit action was allowed: ' . $action);
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }
        }
    }

    private function controller(): ReservationDepositController
    {
        return app(ReservationDepositController::class);
    }

    public function test_booking_deposit_is_added_adjusted_and_removed_from_extra_cash(): void
    {
        $this->createDeliveryTables();
        $user = $this->createUser('cashier');
        $client = Client::create(['name' => 'Customer', 'code' => 3]);
        $stock = \Mockery::mock(\App\Services\ReservationsService::class)->makePartial();
        $stock->shouldReceive('assertAvailable')->andReturnNull();
        $controller = app(\App\Http\Controllers\ReservationController::class);
        $data = [
            'client_id' => $client->id, 'warehouse_id' => 1, 'GrandTotal' => 100,
            'deposit_amount' => 20.50, 'deposit_reglement' => 'Cash',
            'details' => [['product_id' => 1, 'quantity' => 1, 'price' => 100, 'total' => 100]],
        ];
        $id = $controller->store($this->request($user, $data), $stock)->getData(true)['id'];
        $this->assertSame(20.5, $this->cashBalance());
        $this->assertSame(1, \App\Models\CashAddition::count());

        $data['deposit_amount'] = 35.25;
        $controller->update($this->request($user, $data), $stock, $id);
        $this->assertSame(35.25, $this->cashBalance());
        $controller->update($this->request($user, $data), $stock, $id);
        $this->assertSame(2, \App\Models\CashAddition::count());

        $data['deposit_amount'] = 0;
        $controller->update($this->request($user, $data), $stock, $id);
        $this->assertSame(0.0, $this->cashBalance());
        $this->assertSame(3, \App\Models\CashAddition::count());
    }

    public function test_delivery_settles_deposit_once_and_preserves_invoice_payments(): void
    {
        $this->createDeliveryTables();
        [$user, $reservation, $deposit] = $this->cashFixture();
        $cash = app(\App\Services\ReservationDepositCashService::class);
        $cash->sync($deposit);
        $this->assertSame(20.5, $this->cashBalance());
        $this->assertSame('20.50', $this->cashierReport($user)['expected_cash_total']);

        $controller = app(\App\Http\Controllers\ReservationController::class);
        $rewards = \Mockery::mock(\App\Services\RewardsService::class);
        $rewards->shouldReceive('earnFromSale')->once();
        $request = $this->request($user, ['payment_amount' => 79.5, 'Reglement' => 'Cash']);
        $response = $controller->deliver($request, $reservation->id, app(\App\Services\ReservationsService::class), $rewards)->getData(true);
        $sale = \App\Models\Sale::findOrFail($response['sale_id']);
        $this->assertSame(100.0, $sale->paid_amount);
        $this->assertSame('paid', $sale->payment_statut);
        $this->assertSame(100.0, (float) \App\Models\PaymentSale::sum('montant'));
        $this->assertSame(0.0, $this->cashBalance());
        $this->assertSame(ReservationDeposit::STATUS_USED, $deposit->fresh()->status);
        $deduction = \App\Models\CashAddition::where('type', 'deduction')->firstOrFail();
        $this->assertSame($sale->id, $deduction->sale_id);
        $this->assertSame(20.5, $deduction->amount);
        $cash->sync($deposit->fresh(), $user->id, $sale);
        $this->assertSame(2, \App\Models\CashAddition::count());
        $this->assertSame('100.00', $this->cashierReport($user)['expected_cash_total']);

        try {
            $controller->deliver($request, $reservation->id, app(\App\Services\ReservationsService::class), $rewards);
            $this->fail('Repeated delivery must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertSame(1, \App\Models\Sale::count());
            $this->assertSame(2, \App\Models\CashAddition::count());
        }
    }

    public function test_failed_delivery_rolls_back_invoice_and_cash_settlement(): void
    {
        $this->createDeliveryTables();
        [$user, $reservation, $deposit] = $this->cashFixture();
        app(\App\Services\ReservationDepositCashService::class)->sync($deposit);
        $rewards = \Mockery::mock(\App\Services\RewardsService::class);
        $rewards->shouldReceive('earnFromSale')->andThrow(new \RuntimeException('Delivery failed'));
        try {
            app(\App\Http\Controllers\ReservationController::class)->deliver(
                $this->request($user, ['payment_amount' => 79.5, 'Reglement' => 'Cash']),
                $reservation->id, app(\App\Services\ReservationsService::class), $rewards
            );
            $this->fail('Delivery should fail.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Delivery failed', $exception->getMessage());
        }
        $this->assertSame(0, \App\Models\Sale::count());
        $this->assertSame(0, \App\Models\PaymentSale::count());
        $this->assertSame(20.5, $this->cashBalance());
        $this->assertSame(ReservationDeposit::STATUS_ACTIVE, $deposit->fresh()->status);
        $this->assertSame(Reservation::STATUS_ACTIVE, $reservation->fresh()->status);
    }

    public function test_refund_settles_cash_and_keeps_receipt_in_historical_report(): void
    {
        $this->createDeliveryTables();
        [$user, $reservation, $deposit] = $this->cashFixture();
        app(\App\Services\ReservationDepositCashService::class)->sync($deposit);
        $this->controller()->refund($this->request($user, ['refund_reason' => 'Canceled']), $deposit->id);
        $this->assertSame(0.0, $this->cashBalance());
        $report = $this->cashierReport($user);
        $this->assertSame('20.50', $report['deposits_received_total']);
        $this->assertSame('20.50', $report['deposits_refunded_total']);
        $this->assertSame('0.00', $report['expected_cash_total']);
        $receiptDay = app(\App\Http\Controllers\ReportController::class)->Report_Cashiers($this->request($user, [
            'SortType' => 'asc', 'date_from' => now()->subDay()->startOfDay()->toDateTimeString(),
            'date_to' => now()->subDay()->endOfDay()->toDateTimeString(),
        ]))->getData(true)['cashiers'][0];
        $this->assertSame('20.50', $receiptDay['expected_cash_total']);
        $this->assertSame('0.00', $receiptDay['deposits_refunded_total']);
    }

    public function test_canceling_a_reservation_refunds_its_deposit_from_extra_cash(): void
    {
        $this->createDeliveryTables();
        [$user, $reservation, $deposit] = $this->cashFixture();
        app(\App\Services\ReservationDepositCashService::class)->sync($deposit);
        $this->assertSame(20.5, $this->cashBalance());

        app(\App\Http\Controllers\ReservationController::class)->cancel($this->request($user), $reservation->id);

        $this->assertSame(Reservation::STATUS_CANCELED, $reservation->fresh()->status);
        $this->assertSame(ReservationDeposit::STATUS_REFUNDED, $deposit->fresh()->status);
        $this->assertSame(0.0, $this->cashBalance());
        $this->assertSame('20.50', $this->cashierReport($user)['deposits_refunded_total']);
    }

    public function test_new_deposit_after_refund_keeps_old_refund_and_uses_latest_deposit(): void
    {
        $this->createDeliveryTables();
        [$user, $reservation, $oldDeposit] = $this->cashFixture();
        $this->controller()->refund($this->request($user, ['refund_reason' => 'Returned']), $oldDeposit->id);
        $stock = \Mockery::mock(\App\Services\ReservationsService::class)->makePartial();
        $stock->shouldReceive('assertAvailable')->andReturnNull();
        app(\App\Http\Controllers\ReservationController::class)->update($this->request($user, [
            'client_id' => $reservation->client_id, 'warehouse_id' => 1, 'GrandTotal' => 100,
            'deposit_amount' => 30, 'deposit_reglement' => 'Cash',
            'details' => [['product_id' => 1, 'quantity' => 1, 'price' => 100, 'total' => 100]],
        ]), $stock, $reservation->id);
        $newDeposit = $reservation->fresh()->deposit;
        $this->assertNotSame($oldDeposit->id, $newDeposit->id);
        $this->assertSame(ReservationDeposit::STATUS_REFUNDED, $oldDeposit->fresh()->status);
        $this->assertSame(ReservationDeposit::STATUS_ACTIVE, $newDeposit->status);
        $this->assertSame(30.0, $this->cashBalance());
        $this->assertSame('30.00', $this->cashierReport($user)['expected_cash_total']);
    }

    public function test_standalone_deposit_also_creates_extra_cash(): void
    {
        $user = $this->createUser('cashier');
        $client = Client::create(['name' => 'Standalone', 'code' => 4, 'phone' => '0598000000']);
        $this->controller()->store($this->request($user, [
            'client_id' => $client->id, 'client_name' => $client->name, 'client_phone' => $client->phone,
            'amount' => 12.75, 'Reglement' => 'Cash',
        ]));
        $this->assertSame(12.75, $this->cashBalance());
        $this->assertNull(ReservationDeposit::first()->reservation_id);
        $this->assertSame(ReservationDeposit::first()->Ref, \App\Models\CashAddition::first()->order_number);
    }

    public function test_pos_sale_spends_standalone_deposit_and_keeps_the_rest(): void
    {
        $this->createDeliveryTables();
        $user = $this->createUser('cashier');
        $client = Client::create(['name' => 'Buyer', 'code' => 11, 'phone' => '0598111111']);
        $this->controller()->store($this->request($user, [
            'client_id' => $client->id, 'client_name' => $client->name, 'client_phone' => $client->phone,
            'amount' => 100, 'Reglement' => 'Cash',
        ]));
        $cash = app(\App\Services\ReservationDepositCashService::class);
        $sale = function ($total) use ($user, $client) {
            return \App\Models\Sale::create([
                'Ref' => 'SL_' . $total, 'client_id' => $client->id, 'warehouse_id' => 1, 'user_id' => $user->id,
                'is_pos' => 1, 'date' => now(), 'GrandTotal' => $total, 'paid_amount' => 0,
            ]);
        };

        // Invoice smaller than the deposit: 60 spent, 40 stays for the customer.
        $this->assertSame(60.0, $cash->payFromDeposits($sale(60), $user->id));
        $this->assertSame(40.0, $this->cashBalance());
        $this->assertSame(40.0, (float) $cash->clientDeposits($client->id)->sum('amount'));
        $root = ReservationDeposit::where('client_id', $client->id)->orderBy('id')->firstOrFail();
        $rest = $cash->clientDeposits($client->id)->firstOrFail();
        $this->assertSame($root->id, (int) $rest->root_deposit_id);
        $history = app(\App\Services\ReservationDepositHistory::class)->history($rest);
        $this->assertSame('100.00', $history['original_amount']);
        $this->assertSame('40.00', $history['history_balance']);
        $this->assertTrue($history['history_complete']);
        $this->assertSame(['received', 'used'], $history['history_events']->pluck('action')->all());

        // Invoice larger than what is left: only the 40 comes from the deposit.
        $this->assertSame(40.0, $cash->payFromDeposits($sale(120), $user->id));
        $this->assertSame(0.0, $this->cashBalance());
        $this->assertSame(100.0, (float) \App\Models\PaymentSale::where('Reglement', 'Reservation Deposit')->sum('montant'));
        $history = app(\App\Services\ReservationDepositHistory::class)->history($root->fresh());
        $this->assertSame('0.00', $history['history_balance']);
        $this->assertSame(['100.00', '-60.00', '-40.00'], $history['history_events']->pluck('amount')->all());
        $this->assertSame(['100.00', '40.00', '0.00'], $history['history_events']->pluck('balance_after')->all());
        $this->assertSame(100.0, (float) $this->cashierReport($user)['deposits_received_total']);
    }

    public function test_deposit_cash_movements_follow_each_actor_across_partial_pos_uses(): void
    {
        $this->createDeliveryTables();
        $receiver = $this->createUser('receiver_a');
        $buyer = $this->createUser('buyer_b');
        $next = $this->createUser('buyer_c');
        $client = Client::create(['name' => 'Cross cashier', 'code' => 51, 'phone' => '0598555555']);
        $this->controller()->store($this->request($receiver, [
            'client_id' => $client->id, 'client_name' => $client->name, 'client_phone' => $client->phone,
            'amount' => 100, 'Reglement' => 'Cash',
        ]));
        $cash = app(\App\Services\ReservationDepositCashService::class);
        $sale = function ($actor, $amount) use ($client) {
            return \App\Models\Sale::create([
                'Ref' => 'SL_cross_' . $amount, 'client_id' => $client->id, 'warehouse_id' => 1,
                'user_id' => $actor->id, 'is_pos' => 1, 'date' => now(),
                'GrandTotal' => $amount, 'paid_amount' => 0,
            ]);
        };
        $firstSale = $sale($buyer, 60);
        $this->assertSame(60.0, $cash->payFromDeposits($firstSale, $buyer->id));
        $this->assertSame(40.0, $this->cashBalance());
        $rest = $cash->clientDeposits($client->id)->firstOrFail();
        $this->assertSame(40.0, $rest->amount);
        $this->assertSame($receiver->id, $rest->received_by);
        $this->assertSame(2, \App\Models\CashAddition::count());
        $this->assertDatabaseHas('cash_additions', [
            'user_id' => $buyer->id, 'created_by' => $buyer->id, 'type' => 'deduction',
            'amount' => 60, 'sale_id' => $firstSale->id,
        ]);
        $this->assertDatabaseHas('payment_sales', [
            'user_id' => $buyer->id, 'sale_id' => $firstSale->id, 'montant' => 60,
        ]);
        $cash->sync($rest, $buyer->id);
        $this->assertSame(2, \App\Models\CashAddition::count());
        $secondSale = $sale($next, 50);
        $this->assertSame(40.0, $cash->payFromDeposits($secondSale, $next->id));
        $this->assertSame(0.0, $this->cashBalance());
        $this->assertSame(3, \App\Models\CashAddition::count());
        $this->assertDatabaseHas('cash_additions', [
            'user_id' => $receiver->id, 'type' => 'addition', 'amount' => 100,
        ]);
        $this->assertDatabaseHas('cash_additions', [
            'user_id' => $next->id, 'type' => 'deduction', 'amount' => 40,
            'sale_id' => $secondSale->id,
        ]);
        $rows = collect(app(\App\Http\Controllers\ReportController::class)->Report_Cashiers(
            $this->request($receiver, ['SortType' => 'asc'])
        )->getData(true)['cashiers'])->keyBy('username');
        $this->assertSame('100.00', $rows['receiver_a']['cash_additions_total']);
        $this->assertSame('-60.00', $rows['buyer_b']['cash_additions_total']);
        $this->assertSame('-40.00', $rows['buyer_c']['cash_additions_total']);
        // Deposit tender is not new physical cash. The drawer report must not deduct it twice.
        $this->assertSame('100.00', $rows['receiver_a']['expected_cash_total']);
        $this->assertSame('0.00', $rows['buyer_b']['expected_cash_total']);
    }

    public function test_cross_cashier_delivery_and_refund_are_attributed_to_executor(): void
    {
        $this->createDeliveryTables();
        [$receiver, $reservation, $deposit] = $this->cashFixture();
        $actor = $this->createUser('executor_b');
        $cash = app(\App\Services\ReservationDepositCashService::class);
        $cash->sync($deposit, $receiver->id);
        $rewards = \Mockery::mock(\App\Services\RewardsService::class);
        $rewards->shouldReceive('earnFromSale')->once();
        $result = app(\App\Http\Controllers\ReservationController::class)->deliver(
            $this->request($actor, ['payment_amount' => 79.5, 'Reglement' => 'Cash']),
            $reservation->id, app(\App\Services\ReservationsService::class), $rewards
        )->getData(true);
        $this->assertDatabaseHas('cash_additions', [
            'user_id' => $actor->id, 'created_by' => $actor->id, 'type' => 'deduction',
            'amount' => 20.5, 'sale_id' => $result['sale_id'],
        ]);
        $this->assertDatabaseHas('payment_sales', [
            'user_id' => $actor->id, 'sale_id' => $result['sale_id'],
            'Reglement' => 'Reservation Deposit', 'montant' => 20.5,
        ]);
        $this->assertSame($actor->id, $deposit->fresh()->used_by);
        $refund = ReservationDeposit::create([
            'Ref' => 'DEP_REFUND_CROSS', 'client_id' => $reservation->client_id,
            'received_by' => $receiver->id, 'amount' => 50,
            'paid_at' => now()->subDay(), 'status' => ReservationDeposit::STATUS_ACTIVE,
            'Reglement' => 'Cash',
        ]);
        $cash->sync($refund, $receiver->id);
        $this->controller()->refund($this->request($actor, ['refund_reason' => 'Returned']), $refund->id);
        $this->assertDatabaseHas('cash_additions', [
            'reservation_deposit_id' => $refund->id, 'user_id' => $actor->id,
            'created_by' => $actor->id, 'type' => 'deduction', 'amount' => 50,
        ]);
        $this->assertSame($actor->id, $refund->fresh()->refunded_by);
        $this->assertSame(0.0, $this->cashBalance());
    }

    public function test_cross_cashier_adjustment_and_read_only_audit(): void
    {
        $this->createDeliveryTables();
        [$receiver, $reservation, $deposit] = $this->cashFixture();
        $actor = $this->createUser('adjuster_b');
        $cash = app(\App\Services\ReservationDepositCashService::class);
        $cash->sync($deposit, $receiver->id);
        $deposit->update(['amount' => 50]);
        $cash->sync($deposit, $actor->id);
        $this->assertDatabaseHas('cash_additions', [
            'reservation_deposit_id' => $deposit->id, 'type' => 'addition',
            'user_id' => $actor->id, 'created_by' => $actor->id, 'amount' => 29.5,
        ]);
        $deposit->update(['amount' => 30]);
        $cash->sync($deposit, $actor->id);
        $this->assertDatabaseHas('cash_additions', [
            'reservation_deposit_id' => $deposit->id, 'type' => 'deduction',
            'user_id' => $actor->id, 'created_by' => $actor->id, 'amount' => 20,
        ]);
        $this->assertSame(30.0, $this->cashBalance());

        // Simulate a legacy posting and ensure the audit reports, but never repairs, it.
        $this->controller()->refund($this->request($actor, ['refund_reason' => 'Returned']), $deposit->id);
        $refund = \App\Models\CashAddition::where('reservation_deposit_id', $deposit->id)
            ->orderByDesc('id')->firstOrFail();
        $refund->update(['user_id' => $receiver->id]);
        $this->assertSame(0, \Illuminate\Support\Facades\Artisan::call('deposits:audit-cashiers'));
        $this->assertStringContainsString('refund_actor_mismatch', \Illuminate\Support\Facades\Artisan::output());
        $this->assertSame($receiver->id, $refund->fresh()->user_id);
        $this->assertSame(0.0, $this->cashBalance());
    }

    public function test_scheduler_expires_booking_and_preserves_deposit_balance_idempotently(): void
    {
        $this->createDeliveryTables();
        [$user, $reservation, $deposit] = $this->cashFixture();
        $cash = app(\App\Services\ReservationDepositCashService::class);
        $cash->sync($deposit);
        $reservation->update(['expires_at' => now()->addHour()]);
        $this->artisan('reservations:expire')->assertExitCode(0);
        $this->assertSame(Reservation::STATUS_ACTIVE, $reservation->fresh()->status);
        $this->assertSame(0.0, (float) $cash->clientDeposits($reservation->client_id)->sum('amount'));
        $reservation->update(['expires_at' => now()->subMinute()]);
        $this->artisan('reservations:expire')->assertExitCode(0);
        $this->artisan('reservations:expire')->assertExitCode(0);
        $this->assertSame(Reservation::STATUS_EXPIRED, $reservation->fresh()->status);
        $this->assertSame(20.5, (float) $cash->clientDeposits($reservation->client_id)->sum('amount'));
        $this->assertSame(20.5, $this->cashBalance());
        $this->assertSame(1, \App\Models\CashAddition::count());
        $this->assertSame(1, ReservationDeposit::where('reservation_id', $reservation->id)->count());
    }

    public function test_elapsed_booking_deposit_stays_available_without_double_credit(): void
    {
        $this->createDeliveryTables();
        [$user, $reservation, $deposit] = $this->cashFixture();
        $cash = app(\App\Services\ReservationDepositCashService::class);
        $cash->sync($deposit);
        $reservation->update(['expires_at' => now()->addHour()]);
        $this->assertSame(0.0, (float) $cash->clientDeposits($reservation->client_id)->sum('amount'));
        $reservation->update(['expires_at' => now()->subMinute()]);
        $this->assertSame(20.5, (float) $cash->clientDeposits($reservation->client_id)->sum('amount'));
        $this->assertSame(Reservation::STATUS_ACTIVE, $reservation->fresh()->status);
        $this->assertSame(20.5, $this->cashBalance());
        $this->assertSame(1, \App\Models\CashAddition::count());

        $sale = function ($total) use ($user, $reservation) {
            return \App\Models\Sale::create([
                'Ref' => 'SL_expired_' . $total, 'client_id' => $reservation->client_id,
                'warehouse_id' => 1, 'user_id' => $user->id, 'is_pos' => 1,
                'date' => now(), 'GrandTotal' => $total, 'paid_amount' => 0,
            ]);
        };
        $this->assertSame(10.0, $cash->payFromDeposits($sale(10), $user->id));
        $this->assertSame(Reservation::STATUS_EXPIRED, $reservation->fresh()->status);
        $this->assertSame(10.5, (float) $cash->clientDeposits($reservation->client_id)->sum('amount'));
        $this->assertSame(10.5, $this->cashBalance());
        $this->assertSame(10.5, $cash->payFromDeposits($sale(50), $user->id));
        $this->assertSame(0.0, (float) $cash->clientDeposits($reservation->client_id)->sum('amount'));
        $this->assertSame(0.0, $this->cashBalance());
        $this->assertSame(20.5, (float) \App\Models\PaymentSale::where('Reglement', 'Reservation Deposit')->sum('montant'));
        $this->assertSame(2, ReservationDeposit::where('reservation_id', $reservation->id)->count());
        app(\App\Services\ReservationsService::class)->expireOldReservations();
        $this->assertSame(0.0, $this->cashBalance());
    }

    public function test_canceled_and_delivered_booking_deposits_are_never_available(): void
    {
        [$user, $reservation, $deposit] = $this->cashFixture();
        $cash = app(\App\Services\ReservationDepositCashService::class);
        $reservation->update(['expires_at' => now()->subHour()]);
        foreach ([Reservation::STATUS_CANCELED, Reservation::STATUS_DELIVERED] as $status) {
            $reservation->update(['status' => $status]);
            $this->assertSame(0.0, (float) $cash->clientDeposits($reservation->client_id)->sum('amount'));
        }
    }

    public function test_automatic_cash_movement_cannot_be_canceled_independently(): void
    {
        [$user, $reservation, $deposit] = $this->cashFixture();
        app(\App\Services\ReservationDepositCashService::class)->sync($deposit);
        $this->expectException(ValidationException::class);
        app(\App\Http\Controllers\CashAdditionController::class)->cancel(
            $this->request($user, ['cancel_reason' => 'manual cancel']), \App\Models\CashAddition::first()->id
        );
    }

    public function test_migration_backfills_only_outstanding_deposits(): void
    {
        [$user, $reservation, $deposit] = $this->cashFixture();
        Schema::table('cash_additions', function (Blueprint $table) {
            $table->dropColumn('reservation_deposit_id');
        });
        require_once database_path('migrations/2026_11_11_000002_link_reservation_deposits_to_cash_additions.php');
        $migration = new \LinkReservationDepositsToCashAdditions;
        $migration->up();
        $this->assertSame(20.5, $this->cashBalance());
        $this->assertSame($deposit->paid_at->format('Y-m-d H:i:s'), \App\Models\CashAddition::first()->date->format('Y-m-d H:i:s'));
        app(\App\Services\ReservationDepositCashService::class)->sync($deposit);
        $this->assertSame(1, \App\Models\CashAddition::count());
        $migration->down();
        $this->assertSame(0, \App\Models\CashAddition::count());
    }

    private function cashFixture(): array
    {
        $user = $this->createUser('cashier');
        $client = Client::create(['name' => 'Cash Customer', 'code' => 9]);
        $reservation = Reservation::create([
            'Ref' => 'RS_CASH', 'client_id' => $client->id, 'warehouse_id' => 1, 'user_id' => $user->id,
            'date' => now()->subDay(), 'GrandTotal' => 100, 'deposit_amount' => 20.5, 'remaining_amount' => 79.5,
        ]);
        $deposit = ReservationDeposit::create([
            'Ref' => 'DEP_CASH', 'reservation_id' => $reservation->id, 'client_id' => $client->id,
            'received_by' => $user->id, 'amount' => 20.5, 'paid_at' => now()->subDay(),
            'Reglement' => 'Cash', 'status' => ReservationDeposit::STATUS_ACTIVE,
        ]);
        return [$user, $reservation, $deposit];
    }

    private function cashBalance(): float
    {
        return (float) \App\Models\CashAddition::selectRaw("SUM(CASE WHEN type = 'deduction' THEN -amount ELSE amount END) as balance")->value('balance');
    }

    private function cashierReport(User $user): array
    {
        return app(\App\Http\Controllers\ReportController::class)->Report_Cashiers(
            $this->request($user, ['SortType' => 'asc'])
        )->getData(true)['cashiers'][0];
    }

    private function createDeliveryTables(): void
    {
        Schema::dropIfExists('reservation_details');
        require_once database_path('migrations/2026_08_29_000002_create_reservation_details_table.php');
        (new \CreateReservationDetailsTable)->up();
        foreach (['sales', 'payment_sales', 'sale_returns', 'takes'] as $name) {
            Schema::dropIfExists($name);
            Schema::create($name, function (Blueprint $table) use ($name) {
                $table->increments('id');
                $table->integer('user_id');
                $table->timestamp('date');
                $table->timestamps();
                $table->softDeletes();
                if ($name === 'takes') {
                    $table->double('amount');
                } elseif ($name === 'payment_sales') {
                    $table->integer('sale_id');
                    $table->string('Ref');
                    $table->string('Reglement');
                    $table->double('montant');
                    $table->double('change');
                    $table->text('notes')->nullable();
                } else {
                    $table->double('GrandTotal')->default(0);
                    $table->double('discount')->default(0);
                    if ($name === 'sales') {
                        $table->string('Ref');
                        $table->integer('client_id');
                        $table->integer('warehouse_id');
                        $table->integer('is_pos');
                        foreach (['TaxNet', 'tax_rate', 'shipping', 'paid_amount'] as $column) {
                            $table->double($column)->default(0);
                        }
                        foreach (['notes', 'statut', 'payment_statut', 'type_sale'] as $column) {
                            $table->string($column)->nullable();
                        }
                    }
                }
            });
        }
    }

    private function request(User $user, array $data = []): Request
    {
        Auth::login($user);

        $request = Request::create('/api/reservation-deposits', 'GET', $data);
        $request->setUserResolver(function () use ($user) {
            return $user;
        });

        return $request;
    }

    private function createUser(string $username): User
    {
        $role = Role::create([
            'name' => 'Admin',
            'label' => 'Admin',
        ]);

        $user = User::create([
            'firstname' => ucfirst($username),
            'lastname' => 'User',
            'username' => $username,
            'email' => $username . '@example.test',
            'password' => bcrypt('password'),
            'phone' => '000',
            'role_id' => $role->id,
            'statut' => 1,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);
        $user->roles()->attach($role->id);

        $permissionId = \DB::table('permissions')->insertGetId([
            'name' => 'record_view',
            'label' => 'View all records',
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);
        \DB::table('permission_role')->insert([
            'permission_id' => $permissionId,
            'role_id' => $role->id,
        ]);

        return $user;
    }
}
