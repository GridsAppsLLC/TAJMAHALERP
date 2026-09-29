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
            $table->integer('reservation_id');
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

        Gate::before(function () {
            return true;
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

    private function controller(): ReservationDepositController
    {
        return app(ReservationDepositController::class);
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
